<?php

namespace App\Http\Controllers;

use App\Models\DeliveryZone;
use App\Services\BookingService;
use App\Services\CartService;
use App\Services\DeliveryService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class CheckoutController extends Controller
{
    public function __construct(
        private CartService $cart,
        private BookingService $bookings,
        private PaymentService $payments,
        private DeliveryService $deliveries,
    ) {}

    public function quote(Request $r): JsonResponse
    {
        $data = $r->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);

        return response()->json($this->deliveries->quote((float) $data['lat'], (float) $data['lng']));
    }

    public function show(Request $r)
    {
        if ($r->user() && ! $r->user()->isCustomer()) {
            abort(403, 'Gunakan akun pelanggan untuk checkout.');
        }

        $summary = $this->cart->summary();
        if ($summary['lines']->isEmpty()) return redirect()->route('cart')->with('error', 'Keranjang masih kosong.');
        if (! $summary['period']) return redirect()->route('cart')->with('error', 'Pilih tanggal sewa terlebih dahulu.');

        return view('checkout.show', [
            'summary' => $summary,
            'user' => $r->user(),
            'origin' => $this->deliveries->origin(),
            'deliveryEnabled' => $this->deliveries->isEnabled(),
            'maxKm' => $this->deliveries->maxKm(),
            'googleMapsKey' => config('rainbase.google_maps.api_key'),
            'zones' => DeliveryZone::where('is_active', true)->orderBy('min_km')->get(),
        ]);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'customer_name' => 'required|string|max:120',
            'customer_phone' => ['required', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'customer_email' => 'required|email|max:150',
            'customer_address' => 'required_if:fulfillment,delivery|nullable|string|max:500',
            'recipient_name' => 'nullable|string|max:120',
            'recipient_phone' => ['nullable', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'delivery_landmark' => 'nullable|string|max:255',
            'fulfillment' => 'required|in:pickup,delivery,undecided',
            'return_method' => 'required|in:self_return,rainbase_pickup',
            'return_pickup_address' => 'nullable|string|max:500',
            'delivery_lat' => 'nullable|numeric|between:-90,90',
            'delivery_lng' => 'nullable|numeric|between:-180,180',
            'delivery_scheduled_at' => 'nullable|date',
            'return_scheduled_at' => 'nullable|date',
            'payment_method' => 'required|in:qris,virtual_account,bank_transfer,debit,cash',
            'payment_option' => 'required|in:dp,full',
            'notes' => 'nullable|string|max:500',
        ], ['customer_phone.regex' => 'Nomor WhatsApp tidak valid (contoh: 081234567890).']);

        $summary = $this->cart->summary();
        if ($summary['issues']) return redirect()->route('cart')->with('error', implode(' ', $summary['issues']));

        try {
            $booking = $this->bookings->create($r->user(), $summary, $data);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['general' => $e->getMessage()]);
        }
        $this->cart->clear();

        if ($booking->payment_method !== 'cash') {
            $payment = $this->payments->createOnline($booking);
            return redirect()->route('account.payments.show', $payment);
        }
        return redirect()->route('account.bookings.show', $booking)->with('success', 'Booking dibuat. Lakukan pembayaran tunai di lokasi sebelum batas waktu.');
    }
}
