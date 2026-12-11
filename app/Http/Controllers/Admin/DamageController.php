<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DamageReport;
use Illuminate\Http\Request;

class DamageController extends Controller
{
    public function index(Request $r)
    {
        $q = DamageReport::with('booking', 'product', 'unit', 'reporter')->latest();
        if ($r->filled('status')) $q->where('status', $r->status);
        return view('admin.damages', ['reports' => $q->paginate(20)->withQueryString()]);
    }

    public function update(Request $r, DamageReport $damage)
    {
        $d = $r->validate(['status' => 'required|in:open,repairing,resolved', 'charge' => 'nullable|integer|min:0']);
        $damage->update(['status' => $d['status'], 'charge' => $d['charge'] ?? $damage->charge]);
        if ($d['status'] === 'resolved' && $damage->unit && $damage->unit->status === 'damaged') {
            $damage->unit->update(['status' => 'available', 'condition' => 'Baik']);
        }
        return back()->with('success', 'Laporan kerusakan diperbarui.');
    }
}
