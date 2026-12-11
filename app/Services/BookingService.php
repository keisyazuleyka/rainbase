<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Deposit;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookingService
{
    public function __construct(private AvailabilityService $availability, private DeliveryService $deliveries) {}

    /**
     * Create a booking from a priced cart. Product rows are locked in id order so two customers
     * reserving the last unit are serialized and the second one fails the availability re-check.
     */
    public function create(User $user, array $summary, array $data): Booking
    {
        if ($summary['lines']->isEmpty() || ! $summary['period']) {
            throw new RuntimeException('Keranjang kosong atau tanggal sewa belum dipilih.');
        }
        [$from, $to] = $summary['period'];
        if ($from->lt(now()->subMinutes(5))) throw new RuntimeException('Waktu pengambilan sudah lewat.');

        return DB::transaction(function () use ($user, $summary, $data, $from, $to) {
            // Expand to product + size requirements
            $need = [];
            $productIds = [];
            foreach ($summary['lines'] as $line) {
                if ($line['kind'] === 'package') {
                    foreach ($line['model']->items as $pi) {
                        $k = $pi->product_id.':'.($pi->size ?? '');
                        $need[$k] = ($need[$k] ?? 0) + $pi->quantity * $line['qty'];
                        $productIds[] = $pi->product_id;
                    }
                } else {
                    $k = $line['model']->id.':'.($line['size'] ?? '');
                    $need[$k] = ($need[$k] ?? 0) + $line['qty'];
                    $productIds[] = $line['model']->id;
                }
            }
            $productIds = array_values(array_unique($productIds));
            sort($productIds);
            $products = Product::whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $rentAdds = [];
            foreach ($need as $k => $qty) {
                [$pid, $sz] = explode(':', $k);
                $pid = (int) $pid;
                $size = $sz !== '' ? $sz : null;
                $avail = $this->availability->forProduct($pid, $from, $to, null, $size);
                if ($qty > $avail) {
                    $label = $products[$pid]->name.($size ? " (Ukuran {$size})" : '');
                    throw new RuntimeException("Stok {$label} tidak mencukupi untuk periode ini (tersisa {$avail}).");
                }
                $rentAdds[$pid] = ($rentAdds[$pid] ?? 0) + $qty;
            }

            $voucher = null;
            $discount = 0;
            if ($summary['voucher']) {
                $voucher = Voucher::lockForUpdate()->find($summary['voucher']->id);
                if ($err = $voucher->validationError($summary['subtotal'])) throw new RuntimeException($err);
                $discount = $voucher->discountFor($summary['subtotal']);
                $voucher->increment('used_count');
            }

            $fulfillment = $data['fulfillment'];
            $returnMethod = $data['return_method'] ?? 'self_return';
            if ($data['payment_method'] === 'cash' && $fulfillment !== 'pickup') {
                throw new RuntimeException('Pembayaran tunai di lokasi hanya tersedia untuk metode Ambil Sendiri.');
            }

            $deliveryFee = 0;
            $returnPickupFee = 0;
            $distanceKm = null;
            $lat = isset($data['delivery_lat']) && $data['delivery_lat'] !== '' ? (float) $data['delivery_lat'] : null;
            $lng = isset($data['delivery_lng']) && $data['delivery_lng'] !== '' ? (float) $data['delivery_lng'] : null;

            if ($fulfillment === 'delivery' || $returnMethod === 'rainbase_pickup') {
                if ($lat === null || $lng === null) {
                    throw new RuntimeException('Pilih titik lokasi tujuan pada peta untuk menghitung estimasi jarak.');
                }
                $quote = $this->deliveries->quote($lat, $lng);
                if (! $quote['available']) {
                    throw new RuntimeException($quote['reason']);
                }
                $distanceKm = $quote['distance_km'];
                if ($fulfillment === 'delivery') $deliveryFee = $quote['fee'];
                if ($returnMethod === 'rainbase_pickup') $returnPickupFee = $quote['fee'];
            }

            $deliverySchedule = $fulfillment === 'delivery' && ! empty($data['delivery_scheduled_at']) ? Carbon::parse($data['delivery_scheduled_at']) : ($fulfillment === 'delivery' ? $from : null);
            $returnSchedule = $returnMethod === 'rainbase_pickup' && ! empty($data['return_scheduled_at']) ? Carbon::parse($data['return_scheduled_at']) : ($returnMethod === 'rainbase_pickup' ? $to : null);

            $booking = Booking::create([
                'code' => $this->nextCode(),
                'user_id' => $user->id,
                'status' => Booking::PENDING,
                'payment_status' => 'unpaid',
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'],
                'customer_address' => $data['customer_address'] ?? null,
                'recipient_name' => $data['recipient_name'] ?? $data['customer_name'],
                'recipient_phone' => $data['recipient_phone'] ?? $data['customer_phone'],
                'delivery_landmark' => $data['delivery_landmark'] ?? null,
                'pickup_at' => $from,
                'return_at' => $to,
                'fulfillment' => $fulfillment,
                'return_method' => $returnMethod,
                'return_pickup_address' => $returnMethod === 'rainbase_pickup' ? ($data['return_pickup_address'] ?? $data['customer_address'] ?? null) : null,
                'return_pickup_schedule' => $returnSchedule,
                'payment_method' => $data['payment_method'],
                'payment_option' => $data['payment_option'],
                'duration_days' => $summary['days'],
                'rental_subtotal' => $summary['subtotal'],
                'discount' => $discount,
                'delivery_fee' => $deliveryFee,
                'return_pickup_fee' => $returnPickupFee,
                'delivery_distance_km' => $distanceKm,
                'delivery_lat' => $lat,
                'delivery_lng' => $lng,
                'delivery_schedule' => $deliverySchedule,
                'deposit_total' => $summary['deposit'],
                'voucher_id' => $voucher?->id,
                'expires_at' => now()->addMinutes(PaymentService::deadlineMinutesFor($data['payment_method'])),
                'notes' => $data['notes'] ?? null,
            ]);

            $booking->fulfillmentHistories()->create([
                'from_method' => null,
                'to_method' => $fulfillment,
                'to_address' => $booking->customer_address,
                'old_fee' => 0,
                'new_fee' => $deliveryFee,
                'reason' => 'Pilihan awal saat checkout',
                'user_id' => $user->id,
            ]);

            if ($fulfillment === 'delivery') {
                $this->deliveries->createForBooking($booking, 'outbound', (string) $booking->customer_address, $lat, $lng, (float) $distanceKm, $deliveryFee, $deliverySchedule, $data['delivery_landmark'] ?? $data['notes'] ?? null);
            }
            if ($returnMethod === 'rainbase_pickup') {
                $this->deliveries->createForBooking($booking, 'return_pickup', (string) ($booking->return_pickup_address ?? $booking->customer_address), $lat, $lng, (float) $distanceKm, $returnPickupFee, $returnSchedule, $data['notes'] ?? null);
            }

            foreach ($summary['lines'] as $line) {
                if ($line['kind'] === 'package') {
                    $pkg = $line['model'];
                    BookingItem::create(['booking_id' => $booking->id, 'product_id' => null, 'package_id' => $pkg->id, 'name' => $pkg->name, 'quantity' => $line['qty'], 'unit_price' => $pkg->price_per_day, 'unit_deposit' => $pkg->deposit]);
                    foreach ($pkg->items as $pi) {
                        BookingItem::create(['booking_id' => $booking->id, 'product_id' => $pi->product_id, 'package_id' => $pkg->id, 'name' => $pi->product->name, 'size' => $pi->size, 'quantity' => $pi->quantity * $line['qty'], 'unit_price' => 0, 'unit_deposit' => 0]);
                    }
                } else {
                    $p = $line['model'];
                    BookingItem::create(['booking_id' => $booking->id, 'product_id' => $p->id, 'name' => $p->name, 'size' => $line['size'] ?? null, 'quantity' => $line['qty'], 'unit_price' => $p->price_per_day, 'unit_deposit' => $p->deposit]);
                }
            }
            foreach ($products as $p) $p->increment('rent_count', $rentAdds[$p->id] ?? 0);

            Deposit::create(['booking_id' => $booking->id, 'amount' => $summary['deposit'], 'status' => 'pending']);
            Invoice::create(['booking_id' => $booking->id, 'number' => 'INV-'.substr($booking->code, 3)]);

            $this->transition($booking, Booking::WAITING_PAYMENT, $user, 'Booking dibuat, menunggu pembayaran');

            Notifier::customer($user, 'booking', 'Booking dibuat', "Booking {$booking->code} berhasil dibuat. Selesaikan pembayaran sebelum {$booking->expires_at->format('d M H:i')}.", route('account.bookings.show', $booking));
            Notifier::team('booking', 'Booking baru '.$booking->code, "{$booking->customer_name} · ".$from->format('d M Y H:i'), route('staff.bookings.show', $booking));

            return $booking;
        });
    }

    public function nextCode(): string
    {
        $prefix = 'RB-'.now()->format('Ymd').'-';
        $last = Booking::where('code', 'like', $prefix.'%')->lockForUpdate()->orderByDesc('code')->value('code');
        $n = $last ? ((int) substr($last, -3)) + 1 : 1;
        return $prefix.str_pad((string) $n, 3, '0', STR_PAD_LEFT);
    }

    public function transition(Booking $booking, string $to, ?User $by = null, ?string $note = null): void
    {
        $from = $booking->status;
        if ($from === $to) return;
        $booking->update(['status' => $to]);
        $booking->histories()->create(['from_status' => $from, 'to_status' => $to, 'user_id' => $by?->id, 'note' => $note]);
    }

    /** Change fulfillment method (pickup / delivery / undecided) with full fee recalculation, task sync & audit log. */
    public function changeFulfillment(Booking $booking, array $data, User $by, ?string $reason = null): Booking
    {
        return DB::transaction(function () use ($booking, $data, $by, $reason) {
            $booking = Booking::lockForUpdate()->with('outboundDelivery', 'payments', 'deposit')->find($booking->id);

            $allowed = $by->isAdmin()
                ? in_array($booking->status, [Booking::PENDING, Booking::WAITING_PAYMENT, Booking::CONFIRMED, Booking::READY], true)
                : $booking->canChangeFulfillment();

            if (! $allowed) {
                throw new RuntimeException('Metode pengambilan tidak dapat diubah karena pesanan sudah diproses/diserahkan.');
            }

            $newMethod = $data['fulfillment'];
            if ($booking->payment_method === 'cash' && $booking->paidTotal() === 0 && $newMethod !== 'pickup') {
                throw new RuntimeException('Pembayaran tunai di lokasi hanya berlaku untuk Ambil Sendiri. Ubah metode pembayaran terlebih dahulu jika ingin Delivery.');
            }

            $oldMethod = $booking->fulfillment;
            $oldAddr = $booking->customer_address;
            $oldFee = $booking->delivery_fee;

            $newFee = 0;
            $distanceKm = $booking->delivery_distance_km;
            $lat = isset($data['delivery_lat']) && $data['delivery_lat'] !== '' ? (float) $data['delivery_lat'] : $booking->delivery_lat;
            $lng = isset($data['delivery_lng']) && $data['delivery_lng'] !== '' ? (float) $data['delivery_lng'] : $booking->delivery_lng;
            $newAddr = $data['customer_address'] ?? $booking->customer_address;
            $schedule = ! empty($data['delivery_scheduled_at']) ? Carbon::parse($data['delivery_scheduled_at']) : ($booking->delivery_schedule ?? $booking->pickup_at);

            if ($newMethod === 'delivery') {
                if ($lat === null || $lng === null) {
                    throw new RuntimeException('Pilih titik lokasi tujuan pada peta untuk menghitung jarak delivery.');
                }
                $quote = $this->deliveries->quote($lat, $lng);
                if (! $quote['available']) {
                    throw new RuntimeException($quote['reason']);
                }
                $distanceKm = $quote['distance_km'];
                $newFee = $quote['fee'];
            }

            $booking->update([
                'fulfillment' => $newMethod,
                'customer_address' => $newAddr,
                'recipient_name' => $data['recipient_name'] ?? $booking->recipient_name ?? $booking->customer_name,
                'recipient_phone' => $data['recipient_phone'] ?? $booking->recipient_phone ?? $booking->customer_phone,
                'delivery_landmark' => $data['delivery_landmark'] ?? $booking->delivery_landmark,
                'delivery_fee' => $newFee,
                'delivery_distance_km' => $distanceKm,
                'delivery_lat' => $lat,
                'delivery_lng' => $lng,
                'delivery_schedule' => $newMethod === 'delivery' ? $schedule : null,
                'pickup_at' => $newMethod === 'pickup' && ! empty($data['pickup_at']) ? Carbon::parse($data['pickup_at']) : $booking->pickup_at,
            ]);

            // Sync Staff outbound delivery task (no duplicates!)
            $existingOut = $booking->deliveries()->where('type', 'outbound')->whereNotIn('status', ['cancelled', 'delivered'])->get();
            if ($newMethod === 'delivery') {
                if ($existingOut->isNotEmpty()) {
                    $primary = $existingOut->first();
                    $primary->update([
                        'address' => (string) $newAddr, 'lat' => $lat, 'lng' => $lng,
                        'distance_km' => (float) $distanceKm, 'fee' => $newFee, 'scheduled_at' => $schedule,
                        'notes' => $data['delivery_landmark'] ?? $primary->notes,
                    ]);
                    // Cancel any extra duplicates if they existed
                    $existingOut->skip(1)->each->update(['status' => 'cancelled']);
                } else {
                    $this->deliveries->createForBooking($booking, 'outbound', (string) $newAddr, $lat, $lng, (float) $distanceKm, $newFee, $schedule, $data['delivery_landmark'] ?? null);
                }
            } else {
                foreach ($existingOut as $d) {
                    $this->deliveries->updateStatus($d, 'cancelled', $by, null, 'Metode pengambilan diubah menjadi '.$booking->fulfillmentLabel());
                }
            }

            app(PaymentService::class)->refreshPaymentStatus($booking);

            $booking->fulfillmentHistories()->create([
                'from_method' => $oldMethod,
                'to_method' => $newMethod,
                'from_address' => $oldAddr,
                'to_address' => $newAddr,
                'old_fee' => $oldFee,
                'new_fee' => $newFee,
                'reason' => $reason ?: ($by->isAdmin() ? 'Diubah oleh Admin' : 'Diubah oleh Customer'),
                'user_id' => $by->id,
            ]);

            $msg = "Metode pengambilan {$booking->code} diubah dari ".(Booking::FULFILLMENT_LABELS[$oldMethod] ?? $oldMethod).' menjadi '.$booking->fulfillmentLabel().'.';
            Notifier::customer($booking->user, 'booking', 'Metode pengambilan diperbarui', $msg, route('account.bookings.show', $booking));
            Notifier::team('booking', 'Perubahan Metode: '.$booking->code, $msg, route('staff.bookings.show', $booking));

            return $booking->fresh();
        });
    }

    /** Cancel and release stock (a cancelled booking no longer matches Booking::HOLDING). */
    public function cancel(Booking $booking, ?User $by, string $reason): void
    {
        DB::transaction(function () use ($booking, $by, $reason) {
            $booking = Booking::lockForUpdate()->find($booking->id);
            $limit = $by?->isOperator() ? [Booking::PENDING, Booking::WAITING_PAYMENT, Booking::CONFIRMED, Booking::READY]
                : [Booking::PENDING, Booking::WAITING_PAYMENT];
            if (! in_array($booking->status, $limit, true)) {
                throw new RuntimeException('Booking pada status ini tidak dapat dibatalkan.');
            }
            $this->releaseUnits($booking);
            $booking->deliveries()->whereNotIn('status', ['delivered', 'cancelled'])->update(['status' => 'cancelled']);
            $booking->update(['cancel_reason' => $reason]);
            $this->transition($booking, Booking::CANCELLED, $by, $reason);
            $this->releaseVoucher($booking);
            Notifier::customer($booking->user, 'cancel', 'Booking dibatalkan', "Booking {$booking->code} dibatalkan. {$reason}", route('account.bookings.show', $booking));
        });
    }

    /** Expire unpaid bookings past their deadline. Returns how many were expired. */
    public function expireOverdue(): int
    {
        app(PaymentService::class)->expirePendingPayments();

        $n = 0;
        Booking::whereIn('status', [Booking::PENDING, Booking::WAITING_PAYMENT])
            ->where('expires_at', '<', now())->pluck('id')->each(function ($id) use (&$n) {
                DB::transaction(function () use ($id, &$n) {
                    $b = Booking::lockForUpdate()->find($id);
                    if (! in_array($b->status, [Booking::PENDING, Booking::WAITING_PAYMENT], true)) return;
                    if ($b->paidTotal() >= $b->requiredToConfirm()) return;
                    $b->deliveries()->whereNotIn('status', ['delivered', 'cancelled'])->update(['status' => 'cancelled']);
                    $this->transition($b, Booking::EXPIRED, null, 'Melewati batas waktu pembayaran');
                    $this->releaseVoucher($b);
                    Notifier::customer($b->user, 'cancel', 'Booking kedaluwarsa', "Batas pembayaran {$b->code} terlewati dan stok dilepas.", route('account.bookings.show', $b));
                    $n++;
                });
            });
        return $n;
    }

    /** Send upcoming pickup, upcoming return, and late return notifications once per booking. */
    public function sendReminders(): int
    {
        $sent = 0;

        Booking::whereIn('status', [Booking::CONFIRMED, Booking::READY])
            ->whereBetween('pickup_at', [now(), now()->addHours(24)])
            ->with('user')->get()->each(function (Booking $b) use (&$sent) {
                $exists = AppNotification::where('user_id', $b->user_id)->where('type', 'upcoming_pickup')->where('body', 'like', "%{$b->code}%")->exists();
                if (! $exists) {
                    Notifier::customer($b->user, 'upcoming_pickup', 'Pengambilan hari ini/besok', "Pengambilan {$b->code} dijadwalkan pada {$b->pickup_at->format('d M Y H:i')}.", route('account.bookings.show', $b));
                    $sent++;
                }
            });

        Booking::where('status', Booking::RENTED)
            ->whereBetween('return_at', [now(), now()->addHours(24)])
            ->with('user')->get()->each(function (Booking $b) use (&$sent) {
                $exists = AppNotification::where('user_id', $b->user_id)->where('type', 'upcoming_return')->where('body', 'like', "%{$b->code}%")->exists();
                if (! $exists) {
                    Notifier::customer($b->user, 'upcoming_return', 'Pengembalian segera jatuh tempo', "Pengembalian {$b->code} dijadwalkan pada {$b->return_at->format('d M Y H:i')}.", route('account.bookings.show', $b));
                    $sent++;
                }
            });

        Booking::where('status', Booking::RENTED)
            ->where('return_at', '<', now())
            ->with('user')->get()->each(function (Booking $b) use (&$sent) {
                $exists = AppNotification::where('user_id', $b->user_id)->where('type', 'late_return')->where('body', 'like', "%{$b->code}%")->exists();
                if (! $exists) {
                    Notifier::customer($b->user, 'late_return', 'Pengembalian terlambat', "Sewa {$b->code} melewati jadwal kembali ({$b->return_at->format('d M Y H:i')}). Denda Rp10.000/jam berlaku.", route('account.bookings.show', $b));
                    Notifier::team('late_return', 'Terlambat: '.$b->code, "{$b->customer_name} melewati jadwal kembali {$b->return_at->format('d M H:i')}.", route('staff.bookings.show', $b));
                    $sent++;
                }
            });

        return $sent;
    }

    private function releaseVoucher(Booking $booking): void
    {
        if ($booking->voucher_id) {
            Voucher::where('id', $booking->voucher_id)->where('used_count', '>', 0)->decrement('used_count');
        }
    }

    /** Free any physical units that were reserved for a booking that will not be picked up. */
    private function releaseUnits(Booking $booking): void
    {
        foreach ($booking->checklists()->where('stage', 'pickup')->with('unit')->get() as $c) {
            if ($c->unit && $c->unit->status === 'reserved') $c->unit->update(['status' => 'available']);
        }
        $booking->checklists()->where('stage', 'pickup')->delete();
    }
}
