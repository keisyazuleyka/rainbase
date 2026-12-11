<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\ProductUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $r)
    {
        $q = Product::with('category')->withCount('units')->latest();
        if ($r->filled('q')) $q->where('name', 'like', '%'.$r->q.'%');
        if ($r->filled('category_id')) $q->where('category_id', $r->category_id);
        return view('admin.products.index', [
            'products' => $q->paginate(15)->withQueryString(),
            'categories' => Category::orderBy('sort_order')->get(),
        ]);
    }

    public function create()
    {
        return $this->formView(new Product(['condition' => 'Sangat Baik', 'is_visible' => true]));
    }

    public function store(Request $r)
    {
        $data = $this->validated($r);
        $units = (int) $r->input('initial_units', 1);
        $product = Product::create($data + ['slug' => $this->uniqueSlug($data['name'])]);
        for ($i = 1; $i <= $units; $i++) {
            ProductUnit::create([
                'product_id' => $product->id,
                'code' => strtoupper(Str::substr(Str::slug($product->name, ''), 0, 4)).'-'.str_pad((string) $product->id, 2, '0', STR_PAD_LEFT).'-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'condition' => 'Baik',
            ]);
        }
        return redirect()->route('admin.products.index')->with('success', "Produk {$product->name} ditambahkan dengan {$units} unit.");
    }

    public function edit(Product $product)
    {
        return $this->formView($product);
    }

    private function formView(Product $product)
    {
        $brands = Brand::where(fn ($q) => $q->where('is_active', true)->when($product->brand_id, fn ($w) => $w->orWhere('id', $product->brand_id)))
            ->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::orderBy('sort_order')->get(),
            'brands' => $brands,
            'productTypes' => ProductType::with('category')->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $r, Product $product)
    {
        $data = $this->validated($r, $product);
        $product->update($data);
        return redirect()->route('admin.products.index')->with('success', "Produk {$product->name} diperbarui.");
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return back()->with('success', 'Produk dihapus.');
    }

    private function validated(Request $r, ?Product $existing = null): array
    {
        $d = $r->validate([
            'category_id' => 'required|exists:categories,id',
            'brand_id' => ['nullable', Rule::exists('brands', 'id')->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $existing?->brand_id ?? 0))],
            'product_type_id' => 'nullable|exists:product_types,id',
            'name' => 'required|string|max:120',
            'description' => 'nullable|string',
            'price_per_day' => 'required|integer|min:1000',
            'deposit' => 'required|integer|min:0',
            'condition' => 'required|string|max:40',
            'weight_kg' => 'nullable|numeric|min:0|max:500',
            'dimensions' => 'nullable|string|max:100',
            'included_items' => 'nullable|string|max:500',
            'terms' => 'nullable|string',
            'spec_keys' => 'nullable|array',
            'spec_vals' => 'nullable|array',
            'photos.*' => 'nullable|image|max:3072',
        ]);

        $specs = [];
        foreach ($r->input('spec_keys', []) as $i => $k) {
            $k = trim((string) $k);
            $v = trim((string) ($r->input('spec_vals', [])[$i] ?? ''));
            if ($k !== '' && $v !== '') $specs[$k] = $v;
        }

        $images = $existing?->images ?? [];
        if ($r->hasFile('photos')) {
            $dir = public_path('images/products');
            if (! is_dir($dir)) mkdir($dir, 0755, true);
            $uploaded = [];
            foreach ($r->file('photos') as $file) {
                $fn = Str::random(12).'.'.$file->getClientOriginalExtension();
                $file->move($dir, $fn);
                $uploaded[] = 'images/products/'.$fn;
            }
            $images = $r->boolean('replace_images') ? $uploaded : array_merge($images, $uploaded);
        }

        $hasSizes = $r->boolean('has_sizes');
        $rawOpts = array_values(array_filter(array_map('trim', explode(',', (string) $r->input('size_options_text', '')))));

        return [
            'category_id' => $d['category_id'],
            'brand_id' => $d['brand_id'] ?? null,
            'product_type_id' => $d['product_type_id'] ?? null,
            'name' => $d['name'],
            'description' => $d['description'] ?? null,
            'price_per_day' => $d['price_per_day'],
            'deposit' => $d['deposit'],
            'condition' => $d['condition'],
            'weight_kg' => $d['weight_kg'] ?? null,
            'dimensions' => $d['dimensions'] ?? null,
            'included_items' => $d['included_items'] ?? null,
            'terms' => $d['terms'] ?? null,
            'specifications' => $specs,
            'images' => $images,
            'is_visible' => $r->boolean('is_visible'),
            'is_featured' => $r->boolean('is_featured'),
            'has_sizes' => $hasSizes,
            'size_type' => $hasSizes ? $r->input('size_type', 'clothing') : null,
            'size_options' => $hasSizes && count($rawOpts) ? $rawOpts : null,
        ];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;
        while (Product::withTrashed()->where('slug', $slug)->exists()) $slug = $base.'-'.(++$i);
        return $slug;
    }
}
