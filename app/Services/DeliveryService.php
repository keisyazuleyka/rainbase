<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Delivery;
use App\Models\DeliveryZone;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonInterface;

class DeliveryService
{
    public function origin(): array
    {
        return [
            'lat' => (float) Setting::get('map_lat', -6.5971),
            'lng' => (float) Setting::get('map_lng', 106.8060),
            'address' => Setting::get('address'),
        ];
    }

    public function isEnabled(): bool
    {
        return Setting::get('delivery_enabled', '1') === '1';
    }

    public function maxKm(): float
    {
        return (float) Setting::get('delivery_max_km', 30);
    }

    /**
     * Demo distance estimation (Haversine * 1.25 road factor) from Rainbase Bogor origin.
     * Clearly labeled as demo estimation in the UI.
     */
    public function estimateDistanceKm(float $lat, float $lng): float
    {
        $origin = $this->origin();
        $earthKm = 6371.0;
        $dLat = deg2rad($lat - $origin['lat']);
        $dLng = deg2rad($lng - $origin['lng']);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($origin['lat'])) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;
        $straightKm = 2 * $earthKm * asin(min(1.0, sqrt($a)));

        return round($straightKm * 1.25, 1);
    }

    public function quote(float $lat, float $lng): array
    {
        $hasMapsKey = ! empty(config('rainbase.google_maps.api_key'));
        if (! $this->isEnabled()) {
            return ['available' => false, 'verified' => $hasMapsKey, 'reason' => 'Layanan Delivery Rainbase sedang tidak aktif.', 'distance_km' => 0, 'fee' => 0, 'zone' => null];
        }

        $km = $this->estimateDistanceKm($lat, $lng);
        $maxKm = $this->maxKm();
        if ($km > $maxKm) {
            return [
                'available' => false,
                'verified' => $hasMapsKey,
                'reason' => "Lokasi berada di luar jangkauan delivery (estimasi {$km} km, maks {$maxKm} km). Silakan pilih Ambil Sendiri / Return Mandiri.",
                'distance_km' => $km,
                'fee' => 0,
                'zone' => null,
            ];
        }

        $zone = DeliveryZone::where('is_active', true)
            ->where('max_km', '>=', $km)
            ->orderBy('max_km')
            ->first();

        if (! $zone) {
            return ['available' => false, 'verified' => $hasMapsKey, 'reason' => 'Zona tarif untuk jarak ini belum tersedia.', 'distance_km' => $km, 'fee' => 0, 'zone' => null];
        }

        return [
            'available' => true,
            'verified' => $hasMapsKey,
            'distance_km' => $km,
            'fee' => $zone->fee,
            'zone' => $zone->label(),
            'reason' => null,
        ];
    }

    public function createForBooking(Booking $booking, string $type, string $address, ?float $lat, ?float $lng, float $km, int $fee, CarbonInterface $scheduledAt, ?string $notes = null): Delivery
    {
        $delivery = Delivery::create([
            'booking_id' => $booking->id,
            'type' => $type,
            'address' => $address,
            'lat' => $lat,
            'lng' => $lng,
            'distance_km' => $km,
            'fee' => $fee,
            'scheduled_at' => $scheduledAt,
            'status' => Delivery::PENDING,
            'notes' => $notes,
        ]);

        $delivery->histories()->create([
            'from_status' => null,
            'to_status' => Delivery::PENDING,
            'user_id' => $booking->user_id,
            'note' => $type === 'return_pickup' ? 'Jadwal pickup pengembalian dibuat' : 'Jadwal delivery awal dibuat',
        ]);

        return $delivery;
    }

    public function updateStatus(Delivery $delivery, string $toStatus, ?User $by = null, ?int $staffId = null, ?string $note = null): void
    {
        $from = $delivery->status;
        $updates = ['status' => $toStatus];
        if ($staffId !== null) $updates['staff_id'] = $staffId ?: null;
        if ($note !== null && $note !== '') $updates['notes'] = $note;

        $delivery->update($updates);

        if ($from !== $toStatus || $note) {
            $delivery->histories()->create([
                'from_status' => $from,
                'to_status' => $toStatus,
                'user_id' => $by?->id,
                'note' => $note ?: (Delivery::LABELS[$toStatus] ?? $toStatus),
            ]);
        }

        if ($from !== $toStatus) {
            $label = Delivery::LABELS[$toStatus] ?? $toStatus;
            Notifier::customer($delivery->booking->user, 'delivery', $delivery->typeLabel().': '.$label, "Status pengantaran {$delivery->booking->code} diperbarui menjadi {$label}.", route('account.bookings.show', $delivery->booking));
        }
    }
}
