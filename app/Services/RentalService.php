<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\DamageReport;
use App\Models\Deposit;
use App\Models\ProductUnit;
use App\Models\RentalChecklist;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RentalService
{
    public function __construct(private BookingService $bookings, private PaymentService $payments) {}

    /** Confirmed -> Ready for Pickup: reserve specific physical units and create the initial checklist. */
    public function prepare(Booking $booking, User $by): void
    {
        DB::transaction(function () use ($booking, $by) {
            $booking = Booking::lockForUpdate()->find($booking->id);
            if ($booking->fulfillment === 'undecided') throw new RuntimeException('Metode pengambilan belum ditentukan oleh customer atau admin.');
            if ($booking->status !== Booking::CONFIRMED) throw new RuntimeException('Hanya booking berstatus Dikonfirmasi yang dapat disiapkan.');

            foreach ($booking->items()->whereNotNull('product_id')->get() as $item) {
                $units = ProductUnit::where('product_id', $item->product_id)
                    ->when($item->size !== null, fn ($q) => $q->where('size', $item->size))
                    ->where('status', 'available')
                    ->orderBy('id')->limit($item->quantity)->lockForUpdate()->get();
                if ($units->count() < $item->quantity) {
                    throw new RuntimeException("Unit {$item->name} yang tersedia di gudang hanya {$units->count()} dari {$item->quantity}. Periksa inventori.");
                }
                foreach ($units as $u) {
                    $u->update(['status' => 'reserved']);
                    RentalChecklist::create([
                        'booking_id' => $booking->id, 'booking_item_id' => $item->id, 'product_unit_id' => $u->id,
                        'stage' => 'pickup', 'condition' => $u->condition, 'accessories' => [], 'checked_by' => $by->id,
                    ]);
                }
            }
            $this->bookings->transition($booking, Booking::READY, $by, 'Peralatan disiapkan');

            if ($booking->fulfillment === 'delivery' && ($del = $booking->outboundDelivery) && $del->status === \App\Models\Delivery::PENDING) {
                app(DeliveryService::class)->updateStatus($del, \App\Models\Delivery::WAITING_DISPATCH, $by, $del->staff_id, 'Peralatan selesai disiapkan untuk diantar');
            }
        });
    }

    /**
     * Ready for Pickup -> Rented. $rows = [checklistId => ['condition' => , 'accessories' => 'a, b', 'notes' => ]]
     */
    public function pickup(Booking $booking, array $rows, User $by): void
    {
        DB::transaction(function () use ($booking, $rows, $by) {
            $booking = Booking::with('payments', 'deposit')->lockForUpdate()->find($booking->id);
            if ($booking->status !== Booking::READY) throw new RuntimeException('Booking belum siap diambil.');
            if ($booking->outstanding() > 0) {
                throw new RuntimeException('Pelunasan diperlukan sebelum serah terima: sisa Rp'.number_format($booking->outstanding(), 0, ',', '.').'. Catat pembayaran terlebih dahulu.');
            }
            foreach ($booking->checklists()->where('stage', 'pickup')->get() as $c) {
                $r = $rows[$c->id] ?? [];
                $c->update([
                    'condition' => $r['condition'] ?? $c->condition,
                    'accessories' => $this->parseList($r['accessories'] ?? ''),
                    'notes' => $r['notes'] ?? null,
                    'checked_by' => $by->id,
                ]);
                $c->unit->update(['status' => 'rented']);
            }
            $this->bookings->transition($booking, Booking::RENTED, $by, 'Peralatan diserahkan ke penyewa');
        });
    }

    /**
     * Rented -> Returned. $data: returned_at, notes, units => [unitId => [result(good|damaged|lost), condition, accessories_complete, notes, charge]]
     */
    public function processReturn(Booking $booking, array $data, User $by): void
    {
        DB::transaction(function () use ($booking, $data, $by) {
            $booking = Booking::lockForUpdate()->find($booking->id);
            if ($booking->status !== Booking::RENTED) throw new RuntimeException('Booking tidak sedang disewa.');

            $returnedAt = Carbon::parse($data['returned_at']);
            $lateMinutes = PenaltyCalculator::lateMinutes($booking->return_at, $returnedAt);
            $penalty = PenaltyCalculator::forMinutes($lateMinutes);
            $damageTotal = 0;

            foreach ($booking->checklists()->where('stage', 'pickup')->with('unit', 'item')->get() as $pick) {
                $r = $data['units'][$pick->id] ?? [];
                $result = $r['result'] ?? 'good';
                $charge = $result === 'good' ? 0 : max(0, (int) ($r['charge'] ?? 0));
                $missing = ! empty($r['missing_accessories']);

                RentalChecklist::create([
                    'booking_id' => $booking->id, 'booking_item_id' => $pick->booking_item_id, 'product_unit_id' => $pick->product_unit_id,
                    'stage' => 'return',
                    'condition' => $result === 'lost' ? 'Hilang' : ($r['condition'] ?? ($result === 'damaged' ? 'Rusak' : $pick->condition)),
                    'accessories' => $pick->accessories,
                    'accessories_complete' => ! $missing,
                    'notes' => $r['notes'] ?? null,
                    'checked_by' => $by->id,
                ]);

                $unit = $pick->unit;
                if ($result === 'good') {
                    $unit->update(['status' => 'available', 'condition' => $r['condition'] ?? $unit->condition]);
                } else {
                    $unit->update(['status' => $result === 'lost' ? 'lost' : 'damaged', 'condition' => $result === 'lost' ? 'Hilang' : 'Rusak']);
                }
                if ($result !== 'good' || $missing) {
                    DamageReport::create([
                        'booking_id' => $booking->id, 'product_id' => $unit->product_id, 'product_unit_id' => $unit->id,
                        'type' => $result === 'lost' ? 'lost' : 'damage',
                        'description' => ($r['notes'] ?? '') ?: ($result === 'good' ? 'Aksesori tidak lengkap' : 'Kerusakan saat pengembalian'),
                        'inspected_on' => $returnedAt->toDateString(), 'reported_by' => $by->id,
                        'charge' => $charge, 'status' => $charge > 0 || $result !== 'good' ? 'open' : 'resolved',
                    ]);
                }
                $damageTotal += $charge;
            }

            $booking->returnRecord()->create([
                'returned_at' => $returnedAt, 'late_minutes' => $lateMinutes, 'penalty' => $penalty,
                'damage_charge' => $damageTotal, 'notes' => $data['notes'] ?? null, 'processed_by' => $by->id,
            ]);
            $booking->update(['actual_return_at' => $returnedAt, 'penalty_amount' => $penalty, 'damage_amount' => $damageTotal]);
            $this->bookings->transition($booking, Booking::RETURNED, $by, $lateMinutes ? "Terlambat {$lateMinutes} menit" : 'Dikembalikan tepat waktu');
            $this->payments->refreshPaymentStatus($booking);
        });
    }

    /**
     * Returned -> Completed. Applies an optional deposit deduction toward penalty/damage, requires the
     * remaining balance to be settled, then refunds whatever deposit is still held.
     */
    public function settle(Booking $booking, int $deduct, ?string $reason, User $by): void
    {
        DB::transaction(function () use ($booking, $deduct, $reason, $by) {
            $booking = Booking::lockForUpdate()->find($booking->id);
            if ($booking->status !== Booking::RETURNED) throw new RuntimeException('Booking belum berstatus Dikembalikan.');
            $deposit = Deposit::lockForUpdate()->where('booking_id', $booking->id)->first();

            $held = $deposit->held();
            $extrasDue = max(0, $booking->extrasTotal() - $deposit->deducted
                - (int) Transaction::where('booking_id', $booking->id)->whereIn('type', ['penalty', 'damage'])->sum('amount'));
            $deduct = max(0, min($deduct, $held, $extrasDue));

            if ($deduct > 0) {
                $deposit->deducted += $deduct;
                $deposit->deduction_reason = $reason ?: 'Denda keterlambatan / kerusakan';
                Transaction::create(['booking_id' => $booking->id, 'type' => 'deposit_deduction', 'amount' => $deduct, 'note' => $deposit->deduction_reason, 'occurred_at' => now()]);
            }
            $deposit->save();
            $booking->unsetRelation('deposit');

            if ($booking->outstanding() > 0) {
                throw new RuntimeException('Masih ada sisa tagihan Rp'.number_format($booking->outstanding(), 0, ',', '.').'. Catat pembayaran atau tambah potongan deposit.');
            }

            $refund = $deposit->held();
            if ($refund > 0) {
                $deposit->refunded += $refund;
                Transaction::create(['booking_id' => $booking->id, 'type' => 'deposit_refund', 'amount' => $refund, 'note' => 'Pengembalian deposit '.$booking->code, 'occurred_at' => now()]);
                Notifier::customer($booking->user, 'deposit', 'Deposit dikembalikan', 'Deposit Rp'.number_format($refund, 0, ',', '.')." untuk {$booking->code} telah dikembalikan.", route('account.bookings.show', $booking));
            }
            $deposit->status = $deposit->deducted > 0 ? ($deposit->refunded > 0 ? 'partial' : 'deducted') : ($deposit->refunded > 0 ? 'refunded' : 'held');
            $deposit->save();

            $this->bookings->transition($booking, Booking::COMPLETED, $by, 'Transaksi sewa diselesaikan');
            $this->payments->refreshPaymentStatus($booking);
        });
    }

    private function parseList(string $s): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,\n]/', $s))));
    }
}
