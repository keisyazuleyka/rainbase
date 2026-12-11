<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Delivery;
use App\Models\Payment;
use App\Models\User;
use App\Services\BookingService;
use App\Services\DeliveryService;
use App\Services\PaymentService;
use App\Services\RentalService;
use Illuminate\Http\Request;
use RuntimeException;

class OperationsController extends Controller
{
    public function dashboard()
    {
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        $todayPickups = Booking::whereIn('status', [Booking::CONFIRMED, Booking::READY])
            ->whereBetween('pickup_at', [$todayStart, $todayEnd])
            ->with('items')->orderBy('pickup_at')->get();

        $todayReturns = Booking::where('status', Booking::RENTED)
            ->whereBetween('return_at', [$todayStart, $todayEnd])
            ->with('items')->orderBy('return_at')->get();

        $lateReturns = Booking::where('status', Booking::RENTED)
            ->where('return_at', '<', now())
            ->with('items')->orderBy('return_at')->get();

        $toPrepare = Booking::where('status', Booking::CONFIRMED)->orderBy('pickup_at')->limit(6)->get();
        $pendingInspections = Booking::where('status', Booking::RETURNED)->with('deposit')->orderBy('actual_return_at')->get();
        $upcoming = Booking::whereIn('status', [Booking::WAITING_PAYMENT, Booking::CONFIRMED, Booking::READY])
            ->where('pickup_at', '>', $todayEnd)->orderBy('pickup_at')->limit(8)->get();

        $offlinePayments = Payment::where('channel', 'offline')->with('booking', 'recorder')->latest()->limit(6)->get();

        $stats = [
            'pickups_today' => $todayPickups->count(),
            'returns_today' => $todayReturns->count(),
            'late' => $lateReturns->count(),
            'to_prepare' => Booking::where('status', Booking::CONFIRMED)->count(),
            'pending_settle' => $pendingInspections->count(),
        ];

        return view('staff.dashboard', compact('todayPickups', 'todayReturns', 'lateReturns', 'toPrepare', 'pendingInspections', 'upcoming', 'offlinePayments', 'stats'));
    }

    public function bookings(Request $r)
    {
        $q = Booking::with('user', 'payments')->latest();
        if ($r->filled('q')) {
            $s = '%'.$r->q.'%';
            $q->where(fn ($w) => $w->where('code', 'like', $s)->orWhere('customer_name', 'like', $s)->orWhere('customer_phone', 'like', $s));
        }
        if ($r->filled('status')) $q->where('status', $r->status);
        return view('staff.bookings', ['bookings' => $q->paginate(15)->withQueryString()]);
    }

    public function show(Booking $booking)
    {
        $booking->load('user', 'items.product', 'payments.recorder', 'deposit', 'histories.user', 'fulfillmentHistories.user', 'checklists.unit', 'returnRecord.processor', 'deliveries.staff');
        return view('staff.show', compact('booking'));
    }

    public function changeFulfillment(Request $r, Booking $booking, BookingService $svc)
    {
        abort_unless(auth()->user()->isAdmin(), 403, 'Hanya Admin yang dapat mengubah metode pengambilan.');
        $data = $r->validate([
            'fulfillment' => 'required|in:pickup,delivery,undecided',
            'customer_address' => 'required_if:fulfillment,delivery|nullable|string|max:500',
            'recipient_name' => 'nullable|string|max:120',
            'recipient_phone' => 'nullable|string|max:30',
            'delivery_landmark' => 'nullable|string|max:255',
            'delivery_lat' => 'nullable|numeric|between:-90,90',
            'delivery_lng' => 'nullable|numeric|between:-180,180',
            'delivery_scheduled_at' => 'nullable|date',
            'reason' => 'required|string|max:255',
        ]);
        try {
            $svc->changeFulfillment($booking, $data, auth()->user(), $data['reason']);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', "Metode pengambilan {$booking->code} diperbarui.");
    }

    public function pickups()
    {
        $bookings = Booking::where('status', Booking::READY)
            ->where('fulfillment', '!=', 'delivery')
            ->with('items', 'payments')->orderBy('pickup_at')->paginate(20);
        return view('staff.pickups', compact('bookings'));
    }

    public function returns()
    {
        $bookings = Booking::whereIn('status', [Booking::RENTED, Booking::RETURNED])
            ->with('items', 'deposit', 'returnRecord')->orderBy('return_at')->paginate(20);
        return view('staff.returns', compact('bookings'));
    }

    public function prepare(Booking $booking, RentalService $rental)
    {
        try {
            $rental->prepare($booking, auth()->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', "Unit fisik untuk {$booking->code} disiapkan & siap diambil.");
    }

    public function pickupForm(Booking $booking)
    {
        if ($booking->status !== Booking::READY) {
            return redirect()->route('staff.bookings.show', $booking)->with('error', 'Booking harus berstatus Siap Diambil.');
        }
        $booking->load('checklists.unit.product', 'payments', 'deposit');
        return view('staff.pickup-form', compact('booking'));
    }

    public function pickup(Request $r, Booking $booking, RentalService $rental)
    {
        $r->validate([
            'rows' => 'required|array',
            'rows.*.condition' => 'required|string|max:40',
            'rows.*.accessories' => 'nullable|string|max:300',
            'rows.*.notes' => 'nullable|string|max:300',
        ]);
        try {
            $rental->pickup($booking, $r->input('rows', []), auth()->user());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        return redirect()->route('staff.bookings.show', $booking)->with('success', "Serah terima {$booking->code} selesai. Status kini Disewa.");
    }

    public function returnForm(Booking $booking)
    {
        if ($booking->status !== Booking::RENTED) {
            return redirect()->route('staff.bookings.show', $booking)->with('error', 'Booking harus berstatus Disewa.');
        }
        $booking->load(['checklists' => fn ($q) => $q->where('stage', 'pickup')->with('unit.product'), 'deposit']);
        return view('staff.return-form', compact('booking'));
    }

    public function processReturn(Request $r, Booking $booking, RentalService $rental)
    {
        $data = $r->validate([
            'returned_at' => 'required|date',
            'notes' => 'nullable|string|max:500',
            'units' => 'required|array',
            'units.*.result' => 'required|in:good,damaged,lost',
            'units.*.condition' => 'nullable|string|max:40',
            'units.*.charge' => 'nullable|integer|min:0',
            'units.*.missing_accessories' => 'nullable|boolean',
            'units.*.notes' => 'nullable|string|max:300',
        ]);
        try {
            $rental->processReturn($booking, $data, auth()->user());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        return redirect()->route('staff.bookings.show', $booking)->with('success', 'Pengembalian & inspeksi dicatat. Silakan selesaikan pembayaran / pengembalian deposit.');
    }

    public function settle(Request $r, Booking $booking, RentalService $rental)
    {
        $data = $r->validate([
            'deduct' => 'nullable|integer|min:0',
            'reason' => 'nullable|string|max:255',
        ]);
        try {
            $rental->settle($booking, (int) ($data['deduct'] ?? 0), $data['reason'] ?? null, auth()->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', "Transaksi {$booking->code} selesai & deposit diproses.");
    }

    public function recordPayment(Request $r, Booking $booking, PaymentService $payments)
    {
        $data = $r->validate([
            'amount' => 'required|integer|min:1000',
            'method' => 'required|in:cash,debit,qris,bank_transfer',
            'note' => 'nullable|string|max:255',
        ]);
        try {
            $payments->recordOffline($booking, (int) $data['amount'], $data['method'], auth()->user(), $data['note'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'Pembayaran offline dicatat.');
    }

    public function verifyPayment(Booking $booking, Payment $payment, PaymentService $payments)
    {
        abort_unless($payment->booking_id === $booking->id, 404);
        $payments->markPaid($payment, auth()->user());
        return back()->with('success', "Pembayaran {$payment->reference} diverifikasi.");
    }

    public function cancel(Request $r, Booking $booking, BookingService $bookings)
    {
        $data = $r->validate(['reason' => 'required|string|max:255']);
        try {
            $bookings->cancel($booking, auth()->user(), $data['reason']);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', "Booking {$booking->code} dibatalkan.");
    }

    public function payments(Request $r)
    {
        $q = Payment::with('booking', 'recorder', 'verifier', 'transactions')->latest();
        if ($r->filled('q')) {
            $s = '%'.$r->q.'%';
            $q->where(fn ($w) => $w->where('reference', 'like', $s)
                ->orWhereHas('booking', fn ($b) => $b->where('code', 'like', $s)->orWhere('customer_name', 'like', $s)));
        }
        if ($r->filled('method')) $q->where('method', $r->method);
        if ($r->filled('kind')) $q->where('kind', $r->kind);
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('from')) $q->whereDate('created_at', '>=', $r->from);
        if ($r->filled('to')) $q->whereDate('created_at', '<=', $r->to);

        return view('staff.payments', ['payments' => $q->paginate(20)->withQueryString()]);
    }

    public function paymentShow(Payment $payment)
    {
        $payment->load('booking.user', 'booking.deposit', 'recorder', 'verifier', 'histories.user', 'transactions');
        return view('staff.payment-show', compact('payment'));
    }

    public function rejectPayment(Request $r, Payment $payment, PaymentService $payments)
    {
        $data = $r->validate(['note' => 'required|string|max:255']);
        $payments->markFailed($payment, auth()->user(), $data['note']);
        return back()->with('success', "Pembayaran {$payment->reference} ditolak.");
    }

    public function notifications()
    {
        $items = AppNotification::where('audience', 'admin')->latest('id')->paginate(25);
        return view('staff.notifications', compact('items'));
    }

    public function customer(User $user)
    {
        abort_unless($user->isCustomer(), 404);
        $bookings = $user->bookings()->with('items')->latest()->paginate(15);
        $totalSpent = $user->bookings()->where('status', '!=', Booking::CANCELLED)->sum('rental_subtotal');
        return view('staff.customer', compact('user', 'bookings', 'totalSpent'));
    }

    public function deliveries(Request $r)
    {
        $tab = $r->input('tab', 'all');
        $q = Delivery::with('booking', 'staff', 'histories.user')->orderBy('scheduled_at');

        match ($tab) {
            'outbound' => $q->where('type', 'outbound'),
            'return_pickup' => $q->where('type', 'return_pickup'),
            'on_the_way' => $q->where('status', Delivery::ON_THE_WAY),
            'delivered' => $q->where('status', Delivery::DELIVERED),
            'failed' => $q->where('status', Delivery::FAILED),
            default => null,
        };

        if ($r->filled('q')) {
            $s = '%'.$r->q.'%';
            $q->where(fn ($w) => $w->where('address', 'like', $s)
                ->orWhereHas('booking', fn ($b) => $b->where('code', 'like', $s)->orWhere('customer_name', 'like', $s)));
        }

        $counts = [
            'all' => Delivery::count(),
            'outbound' => Delivery::where('type', 'outbound')->count(),
            'return_pickup' => Delivery::where('type', 'return_pickup')->count(),
            'on_the_way' => Delivery::where('status', Delivery::ON_THE_WAY)->count(),
            'delivered' => Delivery::where('status', Delivery::DELIVERED)->count(),
            'failed' => Delivery::where('status', Delivery::FAILED)->count(),
        ];

        return view('staff.deliveries', [
            'deliveries' => $q->paginate(20)->withQueryString(),
            'tab' => $tab,
            'counts' => $counts,
            'staffList' => User::whereIn('role', [User::STAFF, User::ADMIN])->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function updateDelivery(Request $r, Delivery $delivery, DeliveryService $deliveries)
    {
        $d = $r->validate([
            'status' => 'required|in:'.implode(',', array_keys(Delivery::LABELS)),
            'staff_id' => 'nullable|exists:users,id',
            'note' => 'nullable|string|max:255',
        ]);
        $deliveries->updateStatus($delivery, $d['status'], auth()->user(), $d['staff_id'] ? (int) $d['staff_id'] : null, $d['note'] ?? null);

        return back()->with('success', "Status pengantaran {$delivery->booking->code} diperbarui.");
    }
}
