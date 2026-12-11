<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Services\Notifier;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    private function own(Booking $b): void
    {
        abort_unless($b->user_id === auth()->id(), 404);
    }

    public function start(Booking $booking)
    {
        $this->own($booking);
        try {
            $payment = $this->payments->createOnline($booking);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return redirect()->route('account.payments.show', $payment);
    }

    public function show(Payment $payment)
    {
        $payment->load('booking', 'histories');
        $this->own($payment->booking);
        return view('account.payment', [
            'payment' => $payment, 'booking' => $payment->booking,
            'simulator' => config('rainbase.payment_gateway.simulator') && app()->environment('local', 'testing'),
        ]);
    }

    public function uploadProof(Request $r, Payment $payment)
    {
        $payment->load('booking');
        $this->own($payment->booking);
        if ($payment->status !== Payment::PENDING) {
            return back()->with('error', 'Bukti hanya dapat diunggah untuk pembayaran berstatus Pending.');
        }
        $r->validate(['proof' => 'required|image|max:4096']);
        $dir = public_path('images/proofs');
        if (! is_dir($dir)) mkdir($dir, 0755, true);
        $fn = $payment->reference.'-'.Str::random(6).'.'.$r->file('proof')->getClientOriginalExtension();
        $r->file('proof')->move($dir, $fn);
        $payment->update(['proof_path' => 'images/proofs/'.$fn]);
        $payment->histories()->create(['from_status' => Payment::PENDING, 'to_status' => Payment::PENDING, 'user_id' => auth()->id(), 'note' => 'Bukti transfer diunggah oleh customer']);

        Notifier::team('payment', 'Bukti transfer '.$payment->booking->code, 'Menunggu verifikasi Staff/Admin.', route('staff.payments.show', $payment));

        return back()->with('success', 'Bukti transfer berhasil diunggah. Menunggu verifikasi Staff/Admin.');
    }

    /** Sandbox only: replays what the gateway would POST to the webhook, with a valid signature. */
    public function simulate(Payment $payment, Request $r)
    {
        $payment->load('booking');
        $this->own($payment->booking);
        abort_unless(config('rainbase.payment_gateway.simulator') && app()->environment('local', 'testing'), 404);

        $gross = (string) $payment->amount;
        $this->payments->handleWebhook([
            'order_id' => $payment->reference, 'status_code' => '200', 'gross_amount' => $gross,
            'transaction_status' => 'settlement', 'signature_key' => PaymentService::signature($payment->reference, '200', $gross),
        ]);
        return redirect()->route('account.bookings.show', $payment->booking)->with('success', 'Pembayaran sandbox berhasil dikonfirmasi.');
    }

    public function webhook(Request $r)
    {
        try {
            $this->payments->handleWebhook($r->all());
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
        return response()->json(['message' => 'ok']);
    }
}
