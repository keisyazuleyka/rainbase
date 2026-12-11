<?php

namespace App\Services;

use App\Models\Package;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Session-backed cart. One rental period applies to the whole cart.
 * Item keys: 'p:1' (no size), 'p:1:L' (sized product), 'k:2' (package).
 */
class CartService
{
    private const KEY = 'rb_cart';

    public function __construct(private AvailabilityService $availability) {}

    public function raw(): array
    {
        return session(self::KEY, ['items' => []]);
    }

    private function save(array $cart): void
    {
        session([self::KEY => $cart]);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    public function setPeriod(string $pickup, string $return): void
    {
        $c = $this->raw();
        $c['pickup_at'] = $pickup;
        $c['return_at'] = $return;
        $this->save($c);
    }

    public static function makeKey(string $kind, int $id, ?string $size = null): string
    {
        $base = ($kind === 'package' ? 'k:' : 'p:').$id;
        return ($kind === 'product' && $size) ? "{$base}:{$size}" : $base;
    }

    public function add(string $kind, int $id, int $qty, ?string $size = null): void
    {
        $c = $this->raw();
        $key = self::makeKey($kind, $id, $size);
        $c['items'][$key] = ($c['items'][$key] ?? 0) + $qty;
        $this->save($c);
    }

    public function setQty(string $key, int $qty): void
    {
        $c = $this->raw();
        if ($qty <= 0) unset($c['items'][$key]); else $c['items'][$key] = $qty;
        $this->save($c);
    }

    public function remove(string $key): void { $this->setQty($key, 0); }

    public function setVoucher(?string $code): void
    {
        $c = $this->raw();
        if ($code) $c['voucher'] = strtoupper(trim($code)); else unset($c['voucher']);
        $this->save($c);
    }

    public function count(): int { return count($this->raw()['items'] ?? []); }

    public function period(): ?array
    {
        $c = $this->raw();
        if (empty($c['pickup_at']) || empty($c['return_at'])) return null;
        $from = Carbon::parse($c['pickup_at']);
        $to = Carbon::parse($c['return_at']);
        return $to->gt($from) ? [$from, $to] : null;
    }

    public static function days(Carbon $from, Carbon $to): int
    {
        return max(1, (int) ceil($from->diffInMinutes($to) / 1440));
    }

    /**
     * Fully priced snapshot of the cart.
     */
    public function summary(string $fulfillment = 'pickup'): array
    {
        $c = $this->raw();
        $period = $this->period();
        $days = $period ? self::days(...$period) : 1;
        $lines = collect();
        $issues = [];

        foreach ($c['items'] ?? [] as $key => $qty) {
            $parts = explode(':', $key);
            $prefix = $parts[0];
            $id = (int) ($parts[1] ?? 0);
            $size = $parts[2] ?? null;

            $model = $prefix === 'k' ? Package::with('items.product')->find($id) : Product::visible()->find($id);
            if (! $model) { $this->remove($key); continue; }

            $avail = null;
            if ($period) {
                $avail = $prefix === 'k'
                    ? $this->availability->forPackage($model, ...$period)
                    : $this->availability->forProduct($model->id, $period[0], $period[1], null, $size);
                if ($qty > $avail) {
                    $label = $size ? "{$model->name} (Ukuran {$size})" : $model->name;
                    $issues[] = "{$label}: tersedia {$avail} untuk periode ini (diminta {$qty}).";
                }
            }

            $lines->push([
                'key' => $key,
                'kind' => $prefix === 'k' ? 'package' : 'product',
                'model' => $model,
                'size' => $size,
                'qty' => $qty,
                'price' => $model->price_per_day,
                'deposit' => $model->deposit,
                'available' => $avail,
                'subtotal' => $model->price_per_day * $qty * $days,
                'deposit_total' => $model->deposit * $qty,
            ]);
        }

        $subtotal = (int) $lines->sum('subtotal');
        $voucher = null;
        $voucherError = null;
        $discount = 0;
        if (! empty($c['voucher'])) {
            $voucher = Voucher::where('code', $c['voucher'])->first();
            $voucherError = $voucher ? $voucher->validationError($subtotal) : 'Kode voucher tidak ditemukan.';
            if ($voucherError) { $voucher = null; } else { $discount = $voucher->discountFor($subtotal); }
        }

        return [
            'lines' => $lines,
            'days' => $days,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'delivery_fee' => $fulfillment === 'delivery' ? (int) Setting::get('delivery_fee', 0) : 0,
            'deposit' => (int) $lines->sum('deposit_total'),
            'voucher' => $voucher,
            'voucher_error' => $voucherError,
            'period' => $period,
            'issues' => $issues,
        ];
    }
}
