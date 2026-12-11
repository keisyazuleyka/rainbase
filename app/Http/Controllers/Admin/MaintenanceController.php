<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Maintenance;
use App\Models\ProductUnit;
use App\Models\Transaction;
use Illuminate\Http\Request;

class MaintenanceController extends Controller
{
    public function index(Request $r)
    {
        $q = Maintenance::with('unit.product')->latest();
        if ($r->filled('status')) $q->where('status', $r->status);
        return view('admin.maintenance', [
            'items' => $q->paginate(20)->withQueryString(),
            'units' => ProductUnit::with('product')->whereNotIn('status', ['lost'])->orderBy('code')->get(),
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'product_unit_id' => 'required|exists:product_units,id',
            'reason' => 'required|string|max:255',
            'starts_on' => 'required|date',
            'ends_on' => 'required|date|after_or_equal:starts_on',
            'cost' => 'nullable|integer|min:0',
            'status' => 'required|in:scheduled,in_progress',
        ]);
        $m = Maintenance::create($d + ['cost' => $d['cost'] ?? 0]);
        if ($d['status'] === 'in_progress') $m->unit->update(['status' => 'maintenance']);
        if ($m->cost > 0) Transaction::create(['type' => 'maintenance', 'amount' => $m->cost, 'note' => "{$m->unit->code}: {$m->reason}", 'occurred_at' => now()]);
        return back()->with('success', 'Jadwal maintenance dibuat.');
    }

    public function update(Request $r, Maintenance $maintenance)
    {
        $d = $r->validate(['status' => 'required|in:scheduled,in_progress,completed', 'cost' => 'nullable|integer|min:0']);
        $maintenance->update([
            'status' => $d['status'],
            'cost' => $d['cost'] ?? $maintenance->cost,
            'completed_on' => $d['status'] === 'completed' ? now()->toDateString() : null,
        ]);
        if ($d['status'] === 'in_progress') $maintenance->unit->update(['status' => 'maintenance']);
        elseif ($d['status'] === 'completed' && $maintenance->unit->status === 'maintenance') $maintenance->unit->update(['status' => 'available', 'condition' => 'Baik']);
        return back()->with('success', 'Status maintenance diperbarui.');
    }
}
