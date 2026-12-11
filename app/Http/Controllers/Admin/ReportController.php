<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Maintenance;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private function range(Request $r): array
    {
        $period = $r->input('period', 'monthly');
        return match ($period) {
            'daily' => [now()->startOfDay(), now()->endOfDay(), 'daily'],
            'yearly' => [now()->startOfYear(), now()->endOfYear(), 'yearly'],
            'custom' => [Carbon::parse($r->input('from', now()->startOfMonth()))->startOfDay(), Carbon::parse($r->input('to', now()))->endOfDay(), 'custom'],
            default => [now()->startOfMonth(), now()->endOfMonth(), 'monthly'],
        };
    }

    public function index(Request $r)
    {
        [$from, $to, $period] = $this->range($r);
        $tx = Transaction::whereBetween('occurred_at', [$from, $to]);

        $summary = [
            'rental' => (int) (clone $tx)->where('type', 'rental')->sum('amount'),
            'penalty' => (int) (clone $tx)->where('type', 'penalty')->sum('amount'),
            'damage' => (int) (clone $tx)->where('type', 'damage')->sum('amount'),
            'deposit_in' => (int) (clone $tx)->where('type', 'deposit_in')->sum('amount'),
            'deposit_refund' => (int) (clone $tx)->where('type', 'deposit_refund')->sum('amount'),
            'deposit_deduction' => (int) (clone $tx)->where('type', 'deposit_deduction')->sum('amount'),
            'maintenance' => (int) Maintenance::whereBetween('starts_on', [$from->toDateString(), $to->toDateString()])->sum('cost'),
            'outstanding' => Booking::whereIn('status', [Booking::CONFIRMED, Booking::READY, Booking::RENTED, Booking::RETURNED])
                ->get()->sum(fn ($b) => $b->outstanding()),
        ];

        $transactions = (clone $tx)->with('booking')->latest('occurred_at')->paginate(25)->withQueryString();
        $topProducts = Product::orderByDesc('rent_count')->limit(8)->get();

        $totalUnits = max(1, ProductUnit::count());
        $rentedUnits = ProductUnit::whereIn('status', ['rented', 'reserved'])->count();
        $utilization = round($rentedUnits / $totalUnits * 100, 1);

        return view('admin.reports', compact('from', 'to', 'period', 'summary', 'transactions', 'topProducts', 'utilization'));
    }

    public function export(Request $r)
    {
        [$from, $to] = $this->range($r);
        $rows = Transaction::whereBetween('occurred_at', [$from, $to])->with('booking')->orderBy('occurred_at')->get();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tanggal', 'Kode Booking', 'Tipe', 'Nominal', 'Catatan']);
            foreach ($rows as $t) {
                fputcsv($out, [$t->occurred_at->format('Y-m-d H:i'), $t->booking?->code ?? '-', $t->type, $t->amount, $t->note]);
            }
            fclose($out);
        }, 'laporan-rainbase-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function analytics()
    {
        $months = collect(range(11, 0))->map(fn ($i) => now()->subMonths($i)->startOfMonth());
        $monthly = $months->map(fn ($m) => [
            'label' => $m->translatedFormat('M Y'),
            'revenue' => (int) Transaction::whereIn('type', ['rental', 'penalty', 'damage'])->whereBetween('occurred_at', [$m, $m->copy()->endOfMonth()])->sum('amount'),
            'bookings' => Booking::whereBetween('created_at', [$m, $m->copy()->endOfMonth()])->count(),
        ]);

        $thisMonth = $monthly->last();
        $prevMonth = $monthly->slice(-2, 1)->first();
        $topProducts = Product::withCount('units')->orderByDesc('rent_count')->limit(8)->get();

        $unitBreakdown = ProductUnit::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $customerStats = [
            'total' => User::where('role', User::CUSTOMER)->count(),
            'repeat' => User::where('role', User::CUSTOMER)->has('bookings', '>=', 2)->count(),
            'avg_value' => (int) round(Booking::where('status', '!=', Booking::CANCELLED)->avg('rental_subtotal') ?? 0),
        ];

        return view('admin.analytics', compact('monthly', 'thisMonth', 'prevMonth', 'topProducts', 'unitBreakdown', 'customerStats'));
    }
}
