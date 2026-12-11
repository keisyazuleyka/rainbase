<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $r)
    {
        $q = User::where('role', User::CUSTOMER)->withCount('bookings')->withSum('bookings', 'rental_subtotal')->latest();
        if ($r->filled('q')) {
            $s = '%'.$r->q.'%';
            $q->where(fn ($w) => $w->where('name', 'like', $s)->orWhere('email', 'like', $s)->orWhere('phone', 'like', $s));
        }
        return view('admin.customers', ['customers' => $q->paginate(20)->withQueryString()]);
    }
}
