<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function index()
    {
        return view('admin.vouchers.index', ['vouchers' => Voucher::latest()->paginate(20)]);
    }

    public function create()
    {
        return view('admin.vouchers.form', ['voucher' => new Voucher(['type' => 'percent', 'is_active' => true, 'min_transaction' => 0])]);
    }

    public function store(Request $r)
    {
        Voucher::create($this->validated($r));
        return redirect()->route('admin.vouchers.index')->with('success', 'Voucher dibuat.');
    }

    public function edit(Voucher $voucher)
    {
        return view('admin.vouchers.form', compact('voucher'));
    }

    public function update(Request $r, Voucher $voucher)
    {
        $voucher->update($this->validated($r, $voucher));
        return redirect()->route('admin.vouchers.index')->with('success', 'Voucher diperbarui.');
    }

    public function destroy(Voucher $voucher)
    {
        $voucher->delete();
        return back()->with('success', 'Voucher dihapus.');
    }

    private function validated(Request $r, ?Voucher $existing = null): array
    {
        $d = $r->validate([
            'code' => 'required|string|max:40|unique:vouchers,code,'.($existing?->id ?? 'NULL'),
            'title' => 'required|string|max:120',
            'description' => 'nullable|string',
            'type' => 'required|in:percent,fixed',
            'value' => 'required|integer|min:1',
            'max_discount' => 'nullable|integer|min:0',
            'min_transaction' => 'nullable|integer|min:0',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'usage_limit' => 'nullable|integer|min:1',
        ]);
        $d['code'] = strtoupper(trim($d['code']));
        $d['min_transaction'] = $d['min_transaction'] ?? 0;
        $d['is_active'] = $r->boolean('is_active');
        return $d;
    }
}
