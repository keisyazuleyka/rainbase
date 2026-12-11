<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Delivery;
use App\Models\Maintenance;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Transaction;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $r, AvailabilityService $availability)
    {
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        $stats = [
            'bookings' => Booking::count(),
            'active_bookings' => Booking::whereIn('status', [Booking::CONFIRMED, Booking::READY, Booking::RENTED])->count(),
            'waiting_payment' => Booking::whereIn('status', [Booking::PENDING, Booking::WAITING_PAYMENT])->count(),
            'rental_revenue' => (int) Transaction::whereIn('type', ['rental', 'penalty', 'damage'])->sum('amount'),
            'units_rented' => ProductUnit::where('status', 'rented')->count(),
            'units_available' => ProductUnit::where('status', 'available')->count(),
            'deliveries_today' => Delivery::where('type', 'outbound')->whereBetween('scheduled_at', [$todayStart, $todayEnd])->count(),
            'returns_today' => Booking::where('status', Booking::RENTED)->whereBetween('return_at', [$todayStart, $todayEnd])->count(),
            'late_returns' => Booking::where('status', Booking::RENTED)->where('return_at', '<', now())->count(),
            'undecided_count' => Booking::where('fulfillment', 'undecided')->whereIn('status', Booking::HOLDING)->count(),
        ];

        $period = $r->input('chart', '6m') === '12m' ? 11 : 5;
        $months = collect(range($period, 0))->map(fn ($i) => now()->subMonths($i)->startOfMonth());
        $revTrend = $months->map(fn ($m) => [
            'label' => $m->translatedFormat('M'),
            'value' => (int) Transaction::whereIn('type', ['rental', 'penalty', 'damage'])
                ->whereBetween('occurred_at', [$m, $m->copy()->endOfMonth()])->sum('amount'),
        ]);

        $recentBookings = Booking::latest()->limit(6)->get();
        $upcomingSchedules = Booking::whereIn('status', [Booking::CONFIRMED, Booking::READY, Booking::RENTED])
            ->orderBy('pickup_at')->limit(6)->get();
        $upcomingDeliveries = Delivery::with('booking', 'staff')
            ->whereNotIn('status', [Delivery::DELIVERED, Delivery::CANCELLED])
            ->orderBy('scheduled_at')->limit(6)->get();

        $lowStock = Product::visible()->withCount('units')->get()
            ->map(function ($p) use ($availability) {
                $p->avail_now = $availability->nowForProduct($p->id);
                return $p;
            })
            ->filter(fn ($p) => $p->avail_now <= 2)
            ->values();

        $maintenanceAlerts = Maintenance::with('unit.product')
            ->whereIn('status', ['scheduled', 'in_progress'])
            ->orderBy('ends_on')->limit(6)->get();

        $topProducts = Product::orderByDesc('rent_count')->limit(5)->get();
        $recentActivities = BookingStatusHistory::with('user')->latest('id')->limit(6)->get();

        return view('admin.dashboard', compact(
            'stats', 'revTrend', 'recentBookings', 'upcomingSchedules',
            'upcomingDeliveries', 'lowStock', 'maintenanceAlerts', 'topProducts', 'recentActivities'
        ));
    }
}
