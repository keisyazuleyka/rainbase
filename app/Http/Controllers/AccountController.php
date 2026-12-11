<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class AccountController extends Controller
{
    private function own(Booking $b): Booking
    {
        abort_unless($b->user_id === auth()->id(), 404);
        return $b;
    }

    public function dashboard(Request $r)
    {
        $u = $r->user();
        $active = $u->bookings()->whereIn('status', Booking::HOLDING)->with('items', 'payments')->orderBy('pickup_at')->get();
        foreach ($active as $b) {
            $this->ensureOverdueNotification($b);
        }
        $recent = $u->bookings()->whereNotIn('status', Booking::HOLDING)->latest()->limit(3)->get();
        $stats = [
            'total' => $u->bookings()->count(),
            'completed' => $u->bookings()->where('status', Booking::COMPLETED)->count(),
            'due' => $active->sum(fn ($b) => $b->outstanding()),
        ];
        $notifications = AppNotification::where('user_id', $u->id)->latest('id')->limit(4)->get();
        return view('account.dashboard', compact('active', 'recent', 'stats', 'notifications'));
    }

    public function bookings(Request $r)
    {
        $q = $r->user()->bookings()->with('items')->latest();
        if ($r->filled('status')) $q->where('status', $r->status);
        return view('account.bookings', ['bookings' => $q->paginate(10)->withQueryString()]);
    }

    public function show(Booking $booking)
    {
        $this->own($booking)->load('items.product', 'payments', 'deposit', 'histories', 'fulfillmentHistories.user', 'returnRecord', 'deliveries.staff', 'deliveries.histories');
        $this->ensureOverdueNotification($booking);
        return view('account.show', compact('booking'));
    }

    private function ensureOverdueNotification(Booking $b): void
    {
        if (! $b->isLate()) {
            return;
        }
        $url = route('account.bookings.show', $b);
        $exists = AppNotification::where('user_id', $b->user_id)->where('type', 'late_return')->where('url', $url)->exists();
        if (! $exists) {
            \App\Services\Notifier::customer(
                $b->user,
                'late_return',
                "Pengembalian Terlambat: {$b->code}",
                "Jadwal kembali ({$b->return_at->format('d M Y H:i')}) telah terlewat. Estimasi denda ".rp($b->estimatedLatePenalty()).". Pengingat ditujukan ke WhatsApp {$b->customer_phone}.",
                $url
            );
        }
    }

    public function changeFulfillment(Request $r, Booking $booking, BookingService $svc)
    {
        $data = $r->validate([
            'fulfillment' => 'required|in:pickup,delivery,undecided',
            'customer_address' => 'required_if:fulfillment,delivery|nullable|string|max:500',
            'recipient_name' => 'nullable|string|max:120',
            'recipient_phone' => ['nullable', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'delivery_landmark' => 'nullable|string|max:255',
            'delivery_lat' => 'nullable|numeric|between:-90,90',
            'delivery_lng' => 'nullable|numeric|between:-180,180',
            'delivery_scheduled_at' => 'nullable|date',
            'pickup_at' => 'nullable|date',
            'reason' => 'nullable|string|max:255',
        ]);
        try {
            $svc->changeFulfillment($this->own($booking), $data, auth()->user(), $data['reason'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'Metode pengambilan berhasil diperbarui.');
    }

    public function invoice(Booking $booking)
    {
        $this->own($booking)->load('items.product', 'payments', 'deposit', 'invoice');
        return view('account.invoice', compact('booking'));
    }

    public function cancel(Booking $booking, BookingService $svc)
    {
        try {
            $svc->cancel($this->own($booking), auth()->user(), 'Dibatalkan oleh pelanggan');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'Booking dibatalkan dan stok dilepas.');
    }

    public function payments(Request $r)
    {
        $payments = Payment::whereHas('booking', fn ($q) => $q->where('user_id', $r->user()->id))->with('booking')->latest()->paginate(15);
        return view('account.payments', compact('payments'));
    }

    public function notifications(Request $r)
    {
        $items = AppNotification::where('user_id', $r->user()->id)->latest('id')->paginate(20);
        return view('account.notifications', compact('items'));
    }

    public function profile() { return view('account.profile'); }

    public function updateProfile(Request $r)
    {
        $data = $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email,'.$r->user()->id,
            'phone' => ['required', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'address' => 'nullable|string|max:500', 'city' => 'nullable|string|max:60',
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);
        if (empty($data['password'])) unset($data['password']);
        $r->user()->update($data);
        return back()->with('success', 'Profil diperbarui.');
    }
}
