<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\Transaction;
use Illuminate\Http\Request;

class DepositController extends Controller
{
    public function index(Request $r)
    {
        $q = Deposit::with('booking')->latest();
        if ($r->filled('status')) $q->where('status', $r->status);
        $summary = [
            'received' => (int) Deposit::sum('received'),
            'deducted' => (int) Deposit::sum('deducted'),
            'refunded' => (int) Deposit::sum('refunded'),
        ];
        $summary['held'] = max(0, $summary['received'] - $summary['deducted'] - $summary['refunded']);
        $logs = Transaction::whereIn('type', ['deposit_in', 'deposit_deduction', 'deposit_refund'])->with('booking')->latest('occurred_at')->limit(12)->get();

        return view('admin.deposits', ['deposits' => $q->paginate(20)->withQueryString(), 'summary' => $summary, 'logs' => $logs]);
    }
}
