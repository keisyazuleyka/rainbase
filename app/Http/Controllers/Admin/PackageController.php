<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PackageController extends Controller
{
    public function index()
    {
        return view('admin.packages.index', ['packages' => Package::with('items.product')->latest()->get()]);
    }

    public function create()
    {
        return view('admin.packages.form', ['package' => new Package(['is_visible' => true]), 'products' => Product::orderBy('name')->get()]);
    }

    public function store(Request $r)
    {
        $data = $this->validated($r);
        $pkg = Package::create($data['attrs'] + ['slug' => Str::slug($data['attrs']['name']).'-'.Str::lower(Str::random(4))]);
        foreach ($data['items'] as $pid => $qty) $pkg->items()->create(['product_id' => $pid, 'quantity' => $qty]);
        return redirect()->route('admin.packages.index')->with('success', "Paket {$pkg->name} dibuat.");
    }

    public function edit(Package $package)
    {
        $package->load('items');
        return view('admin.packages.form', ['package' => $package, 'products' => Product::orderBy('name')->get()]);
    }

    public function update(Request $r, Package $package)
    {
        $data = $this->validated($r);
        $package->update($data['attrs']);
        $package->items()->delete();
        foreach ($data['items'] as $pid => $qty) $package->items()->create(['product_id' => $pid, 'quantity' => $qty]);
        return redirect()->route('admin.packages.index')->with('success', "Paket {$package->name} diperbarui.");
    }

    public function destroy(Package $package)
    {
        $package->delete();
        return back()->with('success', 'Paket dihapus.');
    }

    private function validated(Request $r): array
    {
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'category' => 'required|in:camping,tektok',
            'description' => 'nullable|string',
            'price_per_day' => 'required|integer|min:1000',
            'deposit' => 'required|integer|min:0',
            'product_ids' => 'required|array|min:1',
            'quantities' => 'required|array',
            'image_file' => 'nullable|image|max:3072',
        ]);
        $items = [];
        foreach ($d['product_ids'] as $i => $pid) {
            $qty = max(1, (int) ($d['quantities'][$i] ?? 1));
            if ($pid) $items[(int) $pid] = ($items[(int) $pid] ?? 0) + $qty;
        }
        $attrs = [
            'name' => $d['name'], 'category' => $d['category'], 'description' => $d['description'] ?? null,
            'price_per_day' => $d['price_per_day'], 'deposit' => $d['deposit'],
            'is_visible' => $r->boolean('is_visible'),
        ];
        if ($r->hasFile('image_file')) {
            $dir = public_path('images/packages');
            if (! is_dir($dir)) mkdir($dir, 0755, true);
            $fn = Str::random(10).'.'.$r->file('image_file')->getClientOriginalExtension();
            $r->file('image_file')->move($dir, $fn);
            $attrs['image'] = 'images/packages/'.$fn;
        }
        return compact('attrs', 'items');
    }
}
