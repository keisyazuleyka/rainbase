<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Package;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\ProductUnit;
use App\Models\Voucher;
use App\Services\AvailabilityService;
use App\Services\CartService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function __construct(private AvailabilityService $availability, private CartService $cart) {}

    /** Period used to show stock on listing pages: cart period, query string, or the next 24 hours. */
    private function listingPeriod(Request $r): array
    {
        if ($r->filled('pickup') && $r->filled('return')) {
            try {
                $a = Carbon::parse($r->pickup); $b = Carbon::parse($r->return);
                if ($b->gt($a)) return [$a, $b];
            } catch (\Throwable) {}
        }
        return $this->cart->period() ?? [now(), now()->addDay()];
    }

    private function withStock($products, array $period)
    {
        return $products->each(fn ($p) => $p->stock = $this->availability->forProduct($p->id, ...$period));
    }

    public function home()
    {
        $period = [now(), now()->addDay()];
        $categories = Category::withCount(['products' => fn ($q) => $q->visible()])->orderBy('sort_order')->get();
        $featuredBrands = Brand::active()->featured()->whereHas('products', fn ($q) => $q->visible())->limit(4)->get();
        $marqueeBrands = Brand::active()->marquee()->whereHas('products', fn ($q) => $q->visible())->get();
        $recommended = $this->withStock(Product::visible()->with('category', 'brand')->where('is_featured', true)->orderByDesc('rent_count')->limit(4)->get(), $period);
        $newest = $this->withStock(Product::visible()->with('category', 'brand')->latest('id')->limit(4)->get(), $period);
        $packages = Package::where('is_visible', true)->with('items.product')->orderByRaw("CASE WHEN category = 'camping' THEN 0 ELSE 1 END")->limit(4)->get();
        $vouchers = Voucher::where('is_active', true)->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->limit(2)->get();

        return view('shop.home', compact('categories', 'featuredBrands', 'marqueeBrands', 'recommended', 'newest', 'packages', 'vouchers'));
    }

    public function categories()
    {
        $categories = Category::withCount(['products' => fn ($q) => $q->visible()])->orderBy('sort_order')->get();
        return view('shop.categories', compact('categories'));
    }

    public function catalog(Request $r, ?Category $category = null)
    {
        $period = $this->listingPeriod($r);
        $q = Product::visible()->with('category', 'brand', 'productType');

        if ($category) $q->where('category_id', $category->id);
        elseif ($r->filled('kategori')) $q->whereHas('category', fn ($c) => $c->where('slug', $r->kategori));

        $selectedBrands = array_values(array_filter((array) $r->input('brand', [])));
        if ($selectedBrands) {
            $q->whereHas('brand', fn ($b) => $b->whereIn('slug', $selectedBrands)->where('is_active', true));
        }

        $selectedTypes = array_values(array_filter((array) $r->input('jenis', [])));
        if ($selectedTypes) {
            $q->whereHas('productType', fn ($pt) => $pt->whereIn('slug', $selectedTypes)->where('is_active', true));
        }

        $selectedSize = trim((string) $r->input('ukuran', ''));
        if ($selectedSize !== '') {
            $q->where('has_sizes', true)
                ->whereHas('units', fn ($u) => $u->where('size', $selectedSize)->whereNotIn('status', ['damaged', 'lost']));
        }

        if ($r->filled('q')) $q->where(fn ($w) => $w->where('name', 'like', '%'.$r->q.'%')->orWhere('description', 'like', '%'.$r->q.'%'));
        if ($r->filled('min')) $q->where('price_per_day', '>=', (int) $r->min);
        if ($r->filled('max')) $q->where('price_per_day', '<=', (int) $r->max);

        match ($r->sort) {
            'termurah' => $q->orderBy('price_per_day'),
            'termahal' => $q->orderByDesc('price_per_day'),
            'populer' => $q->orderByDesc('rent_count'),
            default => $q->orderBy('name'),
        };

        $products = $this->withStock($q->get(), $period);
        if ($r->boolean('tersedia')) $products = $products->filter(fn ($p) => $p->stock > 0)->values();

        $categories = Category::withCount(['products' => fn ($q) => $q->visible()])->orderBy('sort_order')->get();
        $brands = Brand::active()->whereHas('products', fn ($p) => $p->visible())
            ->withCount(['products' => fn ($p) => $p->visible()])
            ->orderBy('sort_order')->orderBy('name')->get();
        $productTypes = ProductType::active()
            ->when($category, fn ($pt) => $pt->where('category_id', $category->id))
            ->whereHas('products', fn ($p) => $p->visible())
            ->withCount(['products' => fn ($p) => $p->visible()])
            ->orderBy('sort_order')->orderBy('name')->get();
        $availableSizes = ProductUnit::whereNotNull('size')
            ->whereNotIn('status', ['damaged', 'lost'])
            ->distinct()->orderBy('size')->pluck('size');

        return view('shop.catalog', [
            'products' => $products, 'categories' => $categories, 'brands' => $brands,
            'productTypes' => $productTypes, 'availableSizes' => $availableSizes,
            'selectedBrands' => $selectedBrands, 'selectedTypes' => $selectedTypes, 'selectedSize' => $selectedSize,
            'current' => $category, 'period' => $period,
            'hasPeriod' => $r->filled('pickup') || (bool) $this->cart->period(),
        ]);
    }

    public function category(Request $r, Category $category)
    {
        return $this->catalog($r, $category);
    }

    public function product(Request $r, Product $product)
    {
        abort_unless($product->is_visible, 404);
        $product->load('category', 'brand', 'productType');
        $related = Product::visible()->where('category_id', $product->category_id)->where('id', '!=', $product->id)->limit(4)->get();
        if ($related->count() < 4) {
            $related = $related->merge(Product::visible()->where('category_id', '!=', $product->category_id)->orderByDesc('rent_count')->limit(4 - $related->count())->get());
        }
        $this->withStock($related, [now(), now()->addDay()]);
        $period = $this->cart->period();
        $pRange = $period ?? [now(), now()->addDay()];
        $stockNow = $this->availability->forProduct($product->id, ...$pRange);
        $sizeStocks = $this->availability->sizesForProduct($product, ...$pRange);

        return view('shop.product', compact('product', 'related', 'period', 'stockNow', 'sizeStocks'));
    }

    public function packages()
    {
        $packages = Package::where('is_visible', true)->with('items.product')->get();
        $period = $this->cart->period() ?? [now(), now()->addDay()];
        $packages->each(fn ($p) => $p->stock = $this->availability->forPackage($p, ...$period));
        $campingPackages = $packages->where('category', 'camping')->values();
        $tektokPackages = $packages->where('category', 'tektok')->values();
        return view('shop.packages', compact('packages', 'campingPackages', 'tektokPackages'));
    }

    public function package(Package $package)
    {
        abort_unless($package->is_visible, 404);
        $package->load('items.product');
        $period = $this->cart->period() ?? [now(), now()->addDay()];
        $stock = $this->availability->forPackage($package, ...$period);
        $unitTotal = $package->items->sum(fn ($i) => $i->product->price_per_day * $i->quantity);
        return view('shop.package', compact('package', 'stock', 'period', 'unitTotal'));
    }

    public function location()
    {
        return view('shop.location');
    }

    public function track(Request $r)
    {
        $code = strtoupper(trim((string) $r->input('kode', '')));
        $contact = trim((string) $r->input('kontak', ''));
        $booking = null;
        $error = null;

        if ($code !== '') {
            $found = Booking::with('items', 'payments', 'histories', 'deliveries.staff', 'deliveries.histories', 'returnRecord')
                ->where('code', $code)->first();

            if (! $found) {
                $error = 'Kode booking tidak ditemukan.';
            } else {
                $isOwnerOrOperator = auth()->check() && (auth()->user()->isOperator() || $found->user_id === auth()->id());
                $contactNorm = preg_replace('/\D/', '', $contact);
                $matchesEmail = $contact !== '' && strcasecmp($contact, (string) $found->customer_email) === 0;
                $matchesPhone = $contactNorm !== '' && in_array($contactNorm, array_filter([
                    preg_replace('/\D/', '', (string) $found->customer_phone),
                    preg_replace('/\D/', '', (string) $found->recipient_phone),
                ]), true);

                if ($isOwnerOrOperator || $matchesEmail || $matchesPhone) {
                    $booking = $found;
                } else {
                    $error = 'Masukkan email atau nomor WhatsApp yang digunakan saat booking untuk melihat detail pelacakan.';
                }
            }
        }

        return view('shop.track', compact('booking', 'code', 'contact', 'error'));
    }

    /** JSON availability + price quote for the date picker. */
    public function availability(Request $r): JsonResponse
    {
        $data = $r->validate([
            'kind' => 'required|in:product,package', 'id' => 'required|integer',
            'pickup' => 'required|date', 'return' => 'required|date|after:pickup', 'qty' => 'nullable|integer|min:1',
            'size' => 'nullable|string|max:15',
        ]);
        $from = Carbon::parse($data['pickup']); $to = Carbon::parse($data['return']);
        $days = CartService::days($from, $to);
        $size = $data['size'] ?? null;
        $sizes = [];

        if ($data['kind'] === 'package') {
            $m = Package::with('items')->findOrFail($data['id']);
            $stock = $this->availability->forPackage($m, $from, $to);
        } else {
            $m = Product::visible()->findOrFail($data['id']);
            $sizes = $this->availability->sizesForProduct($m, $from, $to);
            $stock = $m->has_sizes && $size
                ? $this->availability->forProduct($m->id, $from, $to, null, $size)
                : $this->availability->forProduct($m->id, $from, $to);
        }
        $qty = (int) ($data['qty'] ?? 1);

        return response()->json([
            'stock' => $stock, 'days' => $days, 'sizes' => $sizes,
            'rental' => $m->price_per_day * $qty * $days, 'deposit' => $m->deposit * $qty,
            'total' => $m->price_per_day * $qty * $days + $m->deposit * $qty,
            'ok' => $qty <= $stock && (! ($m->has_sizes ?? false) || (bool) $size),
        ]);
    }
}
