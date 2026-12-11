<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories', ['categories' => Category::withCount('products')->orderBy('sort_order')->get()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:80', 'sort_order' => 'nullable|integer|min:0', 'image_file' => 'nullable|image|max:2048']);
        $img = null;
        if ($r->hasFile('image_file')) {
            $dir = public_path('images/categories');
            if (! is_dir($dir)) mkdir($dir, 0755, true);
            $fn = Str::random(10).'.'.$r->file('image_file')->getClientOriginalExtension();
            $r->file('image_file')->move($dir, $fn);
            $img = 'images/categories/'.$fn;
        }
        Category::create(['name' => $d['name'], 'slug' => Str::slug($d['name']).'-'.Str::lower(Str::random(3)), 'sort_order' => $d['sort_order'] ?? 0, 'image' => $img]);
        return back()->with('success', 'Kategori ditambahkan.');
    }

    public function update(Request $r, Category $category)
    {
        $d = $r->validate(['name' => 'required|string|max:80', 'sort_order' => 'nullable|integer|min:0']);
        $category->update(['name' => $d['name'], 'sort_order' => $d['sort_order'] ?? 0]);
        return back()->with('success', 'Kategori diperbarui.');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) return back()->with('error', 'Kategori masih memiliki produk.');
        $category->delete();
        return back()->with('success', 'Kategori dihapus.');
    }
}
