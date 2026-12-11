<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BrandController extends Controller
{
    public function index()
    {
        $brands = Brand::withCount('products')
            ->orderByDesc('is_featured')
            ->orderBy('featured_order')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        return view('admin.brands.index', compact('brands'));
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:80',
            'sort_order' => 'nullable|integer|min:0',
            'featured_order' => 'nullable|integer|min:0',
            'logo' => 'nullable|file|mimes:svg,png,jpg,jpeg,webp|max:2048',
        ]);

        $isFeatured = $r->boolean('is_featured');
        if ($isFeatured && Brand::where('is_featured', true)->count() >= 4) {
            return back()->with('error', 'Maksimal 4 brand unggulan yang dapat dipilih. Nonaktifkan salah satu brand unggulan terlebih dahulu.');
        }

        $slug = Str::slug($d['name']);
        if (Brand::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $logoPath = $this->uploadLogo($r, $slug);

        $brand = Brand::create([
            'name' => $d['name'],
            'slug' => $slug,
            'logo' => $logoPath,
            'is_active' => $r->boolean('is_active', true),
            'is_featured' => $isFeatured,
            'featured_order' => (int) ($d['featured_order'] ?? 0),
            'show_in_marquee' => $r->boolean('show_in_marquee', true),
            'sort_order' => (int) ($d['sort_order'] ?? 0),
        ]);

        if ($r->expectsJson()) {
            return response()->json([
                'brand' => [
                    'id' => $brand->id,
                    'name' => $brand->name,
                    'slug' => $brand->slug,
                    'logo_url' => $brand->logoUrl(),
                    'is_active' => $brand->is_active,
                ],
            ]);
        }

        return back()->with('success', "Brand {$d['name']} ditambahkan.");
    }

    public function update(Request $r, Brand $brand)
    {
        $d = $r->validate([
            'name' => 'required|string|max:80',
            'sort_order' => 'nullable|integer|min:0',
            'featured_order' => 'nullable|integer|min:0',
            'logo' => 'nullable|file|mimes:svg,png,jpg,jpeg,webp|max:2048',
        ]);

        $isFeatured = $r->boolean('is_featured');
        if ($isFeatured && ! $brand->is_featured && Brand::where('is_featured', true)->where('id', '!=', $brand->id)->count() >= 4) {
            return back()->with('error', 'Maksimal 4 brand unggulan yang dapat dipilih. Nonaktifkan salah satu brand unggulan terlebih dahulu.');
        }

        $logoPath = $this->uploadLogo($r, $brand->slug) ?? $brand->logo;

        $brand->update([
            'name' => $d['name'],
            'logo' => $logoPath,
            'is_active' => $r->boolean('is_active'),
            'is_featured' => $isFeatured,
            'featured_order' => (int) ($d['featured_order'] ?? $brand->featured_order),
            'show_in_marquee' => $r->boolean('show_in_marquee'),
            'sort_order' => (int) ($d['sort_order'] ?? $brand->sort_order),
        ]);

        return back()->with('success', "Brand {$brand->name} diperbarui.");
    }

    public function destroy(Brand $brand)
    {
        if ($brand->products()->exists()) {
            return back()->with('error', 'Brand tidak dapat dihapus karena masih terhubung ke produk.');
        }
        $brand->delete();
        return back()->with('success', 'Brand dihapus.');
    }

    private function uploadLogo(Request $r, string $slug): ?string
    {
        if (! $r->hasFile('logo')) {
            return null;
        }
        $dir = public_path('images/brands');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $file = $r->file('logo');
        $fn = $slug.'-'.Str::random(6).'.'.$file->getClientOriginalExtension();
        $file->move($dir, $fn);

        return 'images/brands/'.$fn;
    }
}
