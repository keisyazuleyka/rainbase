<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PaymentService
{
    public function __construct(private BookingService $bookings, private AvailabilityService $availability) {}

    public static function deadlineMinutesFor(string $method): int
    {
        return (int) match ($method) {
            'qris' => Setting::get('deadline_qris_minutes', 15),
            'debit' => Setting::get('deadline_debit_minutes', 15),
            'virtual_account' => Setting::get('deadline_va_minutes', 60),
            'bank_transfer' => Setting::get('deadline_bank_transfer_minutes', 30),
            default => Setting::get('deadline_cash_minutes', 120),
        };
    }

    private function inferKind(Booking $booking): string
    {
        if ($booking->status === Booking::RETURNED) {
            return $booking->penalty_amount > 0 ? 'penalty' : 'damage';
        }
        if ($booking->paidTotal() > 0) return 'settlement';
        return $booking->payment_option === 'dp' ? 'dp' : 'full';
    }

    /** Start an online / manual-transfer payment (pending until verified or gateway webhook confirms). */
    public function createOnline(Booking $booking, ?int $amount = null): Payment
    {
        if (! in_array($booking->status, [Booking::PENDING, Booking::WAITING_PAYMENT, Booking::CONFIRMED, Booking::READY, Booking::RENTED, Booking::RETURNED], true)) {
            throw new RuntimeException('Booking ini tidak dapat dibayar.');
        }
        $due = $booking->outstanding();
        $default = $booking->paidTotal() === 0 ? $booking->requiredToConfirm() : $due;
        $amount = min($amount ?: $default, $due);
        if ($amount <= 0) throw new RuntimeException('Tidak ada tagihan yang harus dibayar.');

        $method = $booking->payment_method === 'cash' ? 'qris' : $booking->payment_method;
        $deadline = now()->addMinutes(self::deadlineMinutesFor($method));
        if ($booking->expires_at && in_array($booking->status, [Booking::PENDING, Booking::WAITING_PAYMENT], true)) {
            $deadline = $booking->expires_at->lt($deadline) ? $booking->expires_at : $deadline;
        }

        $payment = $booking->payments()->create([
            'reference' => $booking->code.'-'.strtoupper(Str::random(5)),
            'method' => $method,
            'channel' => $method === 'bank_transfer' ? 'manual' : 'online',
            'kind' => $this->inferKind($booking),
            'status' => Payment::PENDING,
            'amount' => $amount,
            'expires_at' => $deadline,
        ]);

        $payment->histories()->create([
            'from_status' => null,
            'to_status' => Payment::PENDING,
            'user_id' => $booking->user_id,
            'note' => 'Menunggu pembayaran sebelum '.$deadline->format('d M Y H:i'),
        ]);

        return $payment;
    }

    /** Manual payment recorded by Staff/Admin (cash, card machine, direct transfer). */
    public function recordOffline(Booking $booking, int $amount, string $method, User $by, ?string $note = null): Payment
    {
        if ($amount <= 0) throw new RuntimeException('Nominal pembayaran tidak valid.');
        if (in_array($booking->status, [Booking::CANCELLED, Booking::EXPIRED], true)) throw new RuntimeException('Booking sudah dibatalkan/kedaluwarsa.');

        return DB::transaction(function () use ($booking, $amount, $method, $by, $note) {
            $booking = Booking::lockForUpdate()->find($booking->id);
            if ($amount > $booking->outstanding()) throw new RuntimeException('Nominal melebihi sisa tagihan (Rp'.number_format($booking->outstanding(), 0, ',', '.').').');

            $payment = $booking->payments()->create([
                'reference' => $booking->code.'-'.strtoupper(Str::random(5)),
                'method' => $method,
                'channel' => 'offline',
                'kind' => $this->inferKind($booking),
                'status' => Payment::PENDING,
                'amount' => $amount,
                'note' => $note,
                'recorded_by' => $by->id,
            ]);
            $payment->histories()->create(['from_status' => null, 'to_status' => Payment::PENDING, 'user_id' => $by->id, 'note' => 'Dicatat oleh '.$by->name]);

            $this->markPaid($payment, $by);
            return $payment->fresh();
        });
    }

    /**
     * Settle a payment. Idempotent: gateways retry webhooks, so a paid payment is never applied twice.
     * Allocation order: rental -> delivery -> return_pickup -> deposit_in -> penalty -> damage.
     */
    public function markPaid(Payment $payment, ?User $by = null): Payment
    {
        return DB::transaction(function () use ($payment, $by) {
            $payment = Payment::lockForUpdate()->find($payment->id);
            if ($payment->status === Payment::PAID || $payment->status === Payment::REFUNDED) return $payment;

            $booking = Booking::lockForUpdate()->with('items')->find($payment->booking_id);

            // Late webhook arriving after booking/payment expired: check stock before reactivating.
            if ($payment->status === Payment::EXPIRED || $booking->status === Booking::EXPIRED) {
                $canReactivate = $this->canReactivateBooking($booking);
                if (! $canReactivate) {
                    $payment->update(['status' => Payment::REFUNDED, 'paid_at' => now(), 'note' => trim(($payment->note ?? '').' Pembayaran masuk setelah kedaluwarsa & stok habis — perlu refund.')]);
                    $payment->histories()->create(['from_status' => $payment->getOriginal('status'), 'to_status' => Payment::REFUNDED, 'user_id' => $by?->id, 'note' => 'Masuk setelah expired, stok habis']);
                    Transaction::create([
                        'code' => $this->nextTrxCode(), 'booking_id' => $booking->id, 'payment_id' => $payment->id,
                        'type' => 'refund', 'kind' => 'refund', 'method' => $payment->method, 'status' => 'refunded',
                        'amount' => $payment->amount, 'note' => 'Refund otomatis pembayaran terlambat '.$booking->code, 'occurred_at' => now(),
                    ]);
                    Notifier::team('payment', 'Perlu Refund '.$booking->code, 'Pembayaran masuk setelah expired dan stok habis.', route('staff.bookings.show', $booking));
                    return $payment;
                }
                $this->bookings->transition($booking, Booking::WAITING_PAYMENT, $by, 'Stok masih tersedia untuk pembayaran terlambat');
            }

            $prevStatus = $payment->status;
            $payment->update([
                'status' => Payment::PAID,
                'paid_at' => now(),
                'verified_by' => $by?->id,
                'verified_at' => $by ? now() : null,
            ]);
            $payment->histories()->create([
                'from_status' => $prevStatus,
                'to_status' => Payment::PAID,
                'user_id' => $by?->id,
                'note' => $by ? 'Diverifikasi oleh '.$by->name : 'Dikonfirmasi oleh payment gateway',
            ]);

            $left = $payment->amount;
            $sum = fn (string $type) => (int) Transaction::where('booking_id', $booking->id)->where('type', $type)->sum('amount');
            $deposit = $booking->deposit;

            $parts = [
                'rental' => max(0, $booking->rentalNet() - $sum('rental')),
                'delivery' => max(0, $booking->delivery_fee - $sum('delivery')),
                'return_pickup' => max(0, $booking->return_pickup_fee - $sum('return_pickup')),
                'deposit_in' => max(0, $booking->deposit_total - $deposit->received),
                'penalty' => max(0, $booking->penalty_amount - $sum('penalty')),
                'damage' => max(0, $booking->damage_amount - $sum('damage')),
            ];

            foreach ($parts as $type => $remaining) {
                $take = min($left, $remaining);
                if ($take <= 0) continue;
                $kind = $type === 'rental' ? ($payment->kind ?? 'full') : $type;
                Transaction::create([
                    'code' => $this->nextTrxCode(),
                    'booking_id' => $booking->id,
                    'payment_id' => $payment->id,
                    'type' => $type,
                    'kind' => $kind,
                    'method' => $payment->method,
                    'status' => 'paid',
                    'amount' => $take,
                    'note' => $booking->code.' · '.(Payment::KIND_LABELS[$kind] ?? $type),
                    'recorded_by' => $by?->id ?? $payment->recorded_by,
                    'occurred_at' => now(),
                ]);
                if ($type === 'deposit_in') $deposit->received += $take;
                $left -= $take;
            }
            if ($deposit->isDirty()) {
                $deposit->status = $deposit->received >= $deposit->amount ? 'held' : 'pending';
                $deposit->save();
            }

            $this->refreshPaymentStatus($booking);

            if (in_array($booking->status, [Booking::PENDING, Booking::WAITING_PAYMENT], true)
                && $booking->fresh('payments')->paidTotal() >= $booking->requiredToConfirm()) {
                $this->bookings->transition($booking, Booking::CONFIRMED, $by, 'Pembayaran diterima');
                $booking->update(['expires_at' => null]);
            }

            Notifier::customer($booking->user, 'payment', 'Pembayaran berhasil', 'Pembayaran '.rp($payment->amount)." untuk {$booking->code} telah dikonfirmasi.", route('account.bookings.show', $booking));
            Notifier::team('payment', 'Pembayaran masuk '.$booking->code, rp($payment->amount).' via '.(Booking::METHODS[$payment->method] ?? $payment->method), route('staff.bookings.show', $booking));

            return $payment;
        });
    }

    private function canReactivateBooking(Booking $booking): bool
    {
        if ($booking->pickup_at->lt(now())) return false;
        $need = [];
        foreach ($booking->items()->whereNotNull('product_id')->get() as $item) {
            $need[$item->product_id] = ($need[$item->product_id] ?? 0) + $item->quantity;
        }
        ksort($need);
        Product::whereIn('id', array_keys($need))->orderBy('id')->lockForUpdate()->get();
        foreach ($need as $pid => $qty) {
            if ($qty > $this->availability->forProduct($pid, $booking->pickup_at, $booking->return_at, $booking->id)) {
                return false;
            }
        }
        return true;
    }

    public function markFailed(Payment $payment, ?User $by = null, ?string $note = null): void
    {
        if ($payment->status !== Payment::PENDING) return;
        $payment->update(['status' => Payment::FAILED]);
        $payment->histories()->create(['from_status' => Payment::PENDING, 'to_status' => Payment::FAILED, 'user_id' => $by?->id, 'note' => $note ?: 'Pembayaran gagal/ditolak']);
    }

    /** Expire pending payments past their deadline without touching already-paid ones. */
    public function expirePendingPayments(): int
    {
        $n = 0;
        Payment::where('status', Payment::PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->pluck('id')
            ->each(function ($id) use (&$n) {
                DB::transaction(function () use ($id, &$n) {
                    $p = Payment::lockForUpdate()->find($id);
                    if (! $p || $p->status !== Payment::PENDING) return;
                    $p->update(['status' => Payment::EXPIRED]);
                    $p->histories()->create(['from_status' => Payment::PENDING, 'to_status' => Payment::EXPIRED, 'note' => 'Batas waktu pembayaran berakhir']);
                    $n++;
                });
            });
        return $n;
    }

    public function refreshPaymentStatus(Booking $booking): void
    {
        $booking->unsetRelation('payments');
        $booking->unsetRelation('deposit');
        $paid = $booking->paidTotal();
        $status = $paid <= 0 ? 'unpaid' : ($booking->outstanding() <= 0 ? 'paid' : 'partial');
        $booking->update(['payment_status' => $status]);
    }

    public function nextTrxCode(): string
    {
        return 'TRX-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4));
    }

    /** Gateway signature (Midtrans style): sha512(order_id . status_code . gross_amount . server_key). */
    public static function signature(string $reference, string $statusCode, string $gross): string
    {
        return hash('sha512', $reference.$statusCode.$gross.config('rainbase.payment_gateway.server_key'));
    }

    public function handleWebhook(array $p): Payment
    {
        $given = (string) ($p['signature_key'] ?? '');
        $expected = self::signature((string) ($p['order_id'] ?? ''), (string) ($p['status_code'] ?? ''), (string) ($p['gross_amount'] ?? ''));
        if (! hash_equals($expected, $given)) throw new RuntimeException('Signature tidak valid.');

        $payment = Payment::where('reference', $p['order_id'])->firstOrFail();
        if ((int) $p['gross_amount'] !== $payment->amount) throw new RuntimeException('Nominal tidak cocok.');

        $payment->update(['gateway_payload' => $p]);
        match ($p['transaction_status'] ?? '') {
            'settlement', 'capture' => $this->markPaid($payment),
            'deny', 'cancel', 'failure' => $this->markFailed($payment, null, 'Ditolak oleh gateway'),
            'expire' => $payment->status === Payment::PENDING ? tap($payment)->update(['status' => Payment::EXPIRED])->histories()->create(['from_status' => Payment::PENDING, 'to_status' => Payment::EXPIRED, 'note' => 'Kedaluwarsa di gateway']) : null,
            default => null,
        };
        return $payment->fresh();
    }
}
