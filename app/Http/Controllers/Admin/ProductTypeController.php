<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ProductType;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductTypeController extends Controller
{
    public function index()
    {
        $types = ProductType::with('category')->withCount('products')->orderBy('category_id')->orderBy('sort_order')->orderBy('name')->get();
        $categories = Category::orderBy('sort_order')->get();
        return view('admin.product-types.index', compact('types', 'categories'));
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:80',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $slug = Str::slug($d['name']);
        if (ProductType::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        ProductType::create([
            'category_id' => $d['category_id'],
            'name' => $d['name'],
            'slug' => $slug,
            'sort_order' => (int) ($d['sort_order'] ?? 0),
            'is_active' => $r->boolean('is_active', true),
        ]);

        return back()->with('success', "Jenis produk {$d['name']} ditambahkan.");
    }

    public function update(Request $r, ProductType $productType)
    {
        $d = $r->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:80',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $productType->update([
            'category_id' => $d['category_id'],
            'name' => $d['name'],
            'sort_order' => (int) ($d['sort_order'] ?? $productType->sort_order),
            'is_active' => $r->boolean('is_active'),
        ]);

        return back()->with('success', "Jenis produk {$productType->name} diperbarui.");
    }

    public function destroy(ProductType $productType)
    {
        if ($productType->products()->exists()) {
            return back()->with('error', 'Jenis produk tidak dapat dihapus karena masih digunakan produk.');
        }
        $productType->delete();
        return back()->with('success', 'Jenis produk dihapus.');
    }
}
