<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Product;
use App\Services\AvailabilityService;
use App\Services\CartService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private CartService $cart, private AvailabilityService $availability) {}

    public function index()
    {
        return view('cart.index', ['summary' => $this->cart->summary()]);
    }

    private function periodFrom(Request $r): array
    {
        $r->validate([
            'pickup_date' => 'required|date|after_or_equal:today', 'pickup_time' => 'required|date_format:H:i',
            'return_date' => 'required|date|after_or_equal:pickup_date', 'return_time' => 'required|date_format:H:i',
        ]);
        $from = Carbon::parse("{$r->pickup_date} {$r->pickup_time}");
        $to = Carbon::parse("{$r->return_date} {$r->return_time}");
        abort_if($to->lte($from), back()->withErrors(['general' => 'Waktu kembali harus setelah waktu ambil.'])->withInput());
        abort_if($from->lt(now()), back()->withErrors(['general' => 'Waktu ambil sudah lewat.'])->withInput());

        $open = (int) setting('open_hour'); $close = (int) setting('close_hour');
        foreach ([$from, $to] as $t) {
            $h = $t->hour + $t->minute / 60;
            abort_if($h < $open || $h > $close, back()->withErrors(['general' => "Jam ambil/kembali harus dalam jam operasional ({$open}:00 – {$close}:00)."])->withInput());
        }
        return [$from, $to];
    }

    public function add(Request $r)
    {
        $data = $r->validate(['kind' => 'required|in:product,package', 'id' => 'required|integer', 'qty' => 'required|integer|min:1|max:50', 'size' => 'nullable|string|max:15']);
        [$from, $to] = $this->periodFrom($r);
        $size = null;

        if ($data['kind'] === 'package') {
            $m = Package::where('is_visible', true)->with('items')->findOrFail($data['id']);
            $stock = $this->availability->forPackage($m, $from, $to);
        } else {
            $m = Product::visible()->findOrFail($data['id']);
            if ($m->has_sizes) {
                $size = $data['size'] ?? null;
                if (! $size || ! in_array($size, $m->sizeOptions(), true)) {
                    return back()->withErrors(['general' => 'Pilih ukuran terlebih dahulu sebelum menambahkan ke keranjang.'])->withInput();
                }
                $stock = $this->availability->forProduct($m->id, $from, $to, null, $size);
            } else {
                $stock = $this->availability->forProduct($m->id, $from, $to);
            }
        }
        $key = CartService::makeKey($data['kind'], $m->id, $size);
        $already = $this->cart->raw()['items'][$key] ?? 0;
        if ($data['qty'] + $already > $stock) {
            return back()->withErrors(['general' => "Stok {$m->name}".($size ? " (Ukuran {$size})" : '')." untuk periode ini hanya {$stock} unit."])->withInput();
        }

        $this->cart->setPeriod($from->format('Y-m-d H:i'), $to->format('Y-m-d H:i'));
        $this->cart->add($data['kind'], $m->id, $data['qty'], $size);

        return $r->boolean('buy_now') ? redirect()->route('checkout') : redirect()->route('cart')->with('success', "{$m->name}".($size ? " (Ukuran {$size})" : '').' ditambahkan ke keranjang.');
    }

    public function period(Request $r)
    {
        [$from, $to] = $this->periodFrom($r);
        $this->cart->setPeriod($from->format('Y-m-d H:i'), $to->format('Y-m-d H:i'));
        return redirect()->route('cart')->with('success', 'Tanggal sewa diperbarui.');
    }

    public function update(Request $r, string $key)
    {
        $this->cart->setQty($key, max(0, (int) $r->input('qty', 1)));
        return back();
    }

    public function remove(string $key)
    {
        $this->cart->remove($key);
        return back()->with('success', 'Item dihapus dari keranjang.');
    }

    public function voucher(Request $r)
    {
        $this->cart->setVoucher($r->input('code'));
        return back();
    }
}
