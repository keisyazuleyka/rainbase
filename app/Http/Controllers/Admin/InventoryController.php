<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductUnit;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index(Request $r)
    {
        $q = ProductUnit::with('product')->orderBy('product_id')->orderBy('code');
        if ($r->filled('product_id')) $q->where('product_id', $r->product_id);
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('q')) $q->where('code', 'like', '%'.$r->q.'%');

        return view('admin.inventory.index', [
            'units' => $q->paginate(25)->withQueryString(),
            'products' => Product::orderBy('name')->get(),
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['product_id' => 'required|exists:products,id', 'code' => 'required|string|max:40|unique:product_units,code', 'size' => 'nullable|string|max:15', 'condition' => 'required|string|max:40', 'notes' => 'nullable|string']);
        ProductUnit::create($d + ['status' => 'available']);
        return back()->with('success', "Unit {$d['code']} ditambahkan.");
    }

    public function update(Request $r, ProductUnit $unit)
    {
        $d = $r->validate(['status' => 'required|in:'.implode(',', ProductUnit::STATUSES), 'size' => 'nullable|string|max:15', 'condition' => 'required|string|max:40', 'notes' => 'nullable|string']);
        $unit->update($d);
        return back()->with('success', "Unit {$unit->code} diperbarui.");
    }

    public function show(ProductUnit $unit)
    {
        $unit->load('product', 'maintenances', 'checklists.booking', 'damageReports');
        return view('admin.inventory.show', compact('unit'));
    }
}
