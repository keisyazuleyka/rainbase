<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Maintenance;
use App\Models\Package;
use App\Models\Product;
use App\Models\ProductUnit;
use Carbon\CarbonInterface;

/**
 * Available Stock = Total Stock - Overlapping Active Rentals - Maintenance Units - Unavailable Units.
 */
class AvailabilityService
{
    public function unavailableUnits(int $productId, CarbonInterface $from, CarbonInterface $to, ?string $size = null): int
    {
        $ids = ProductUnit::where('product_id', $productId)
            ->when($size !== null, fn ($q) => $q->where('size', $size))
            ->whereIn('status', ['damaged', 'lost', 'maintenance'])
            ->pluck('id');

        $scheduled = Maintenance::whereIn('status', ['scheduled', 'in_progress'])
            ->whereDate('starts_on', '<=', $to->toDateString())
            ->whereDate('ends_on', '>=', $from->toDateString())
            ->whereHas('unit', fn ($q) => $q->where('product_id', $productId)
                ->when($size !== null, fn ($w) => $w->where('size', $size)))
            ->pluck('product_unit_id');

        return $ids->merge($scheduled)->unique()->count();
    }

    public function overlappingQuantity(int $productId, CarbonInterface $from, CarbonInterface $to, ?int $excludeBookingId = null, ?string $size = null): int
    {
        return (int) BookingItem::where('product_id', $productId)
            ->when($size !== null, fn ($q) => $q->where('size', $size))
            ->whereHas('booking', function ($q) use ($from, $to, $excludeBookingId) {
                $q->whereIn('status', Booking::HOLDING)
                    // Unpaid holds that passed their deadline no longer reserve stock.
                    ->where(fn ($w) => $w->whereNotIn('status', [Booking::PENDING, Booking::WAITING_PAYMENT])
                        ->orWhere('expires_at', '>', now()))
                    ->where('pickup_at', '<', $to)
                    // An overdue rental keeps its stock until it is actually returned.
                    ->where(fn ($w) => $w->where('return_at', '>', $from)->orWhere('status', Booking::RENTED));
                if ($excludeBookingId) $q->where('id', '!=', $excludeBookingId);
            })
            ->sum('quantity');
    }

    public function forProduct(int $productId, CarbonInterface $from, CarbonInterface $to, ?int $excludeBookingId = null, ?string $size = null): int
    {
        $total = ProductUnit::where('product_id', $productId)
            ->when($size !== null, fn ($q) => $q->where('size', $size))
            ->count();
        $available = $total
            - $this->unavailableUnits($productId, $from, $to, $size)
            - $this->overlappingQuantity($productId, $from, $to, $excludeBookingId, $size);

        return max(0, $available);
    }

    public function sizesForProduct(Product $product, CarbonInterface $from, CarbonInterface $to): array
    {
        if (! $product->has_sizes) return [];
        $out = [];
        foreach ($product->sizeOptions() as $s) {
            $out[$s] = $this->forProduct($product->id, $from, $to, null, $s);
        }
        return $out;
    }

    public function forPackage(Package $package, CarbonInterface $from, CarbonInterface $to): int
    {
        $package->loadMissing('items');
        if ($package->items->isEmpty()) return 0;

        return (int) $package->items->map(
            fn ($i) => intdiv($this->forProduct($i->product_id, $from, $to, null, $i->size), max(1, $i->quantity))
        )->min();
    }

    /** Quick indicator for catalog cards: stock right now through tomorrow. */
    public function nowForProduct(int $productId): int
    {
        return $this->forProduct($productId, now(), now()->addDay());
    }
}
