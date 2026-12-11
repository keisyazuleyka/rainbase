<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class StaffController extends Controller
{
    public function index()
    {
        return view('admin.staff', ['staff' => User::where('role', User::STAFF)->latest()->get()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'password' => ['required', Password::min(8)],
        ]);
        $u = new User($d);
        $u->role = User::STAFF;
        $u->email_verified_at = now();
        $u->save();
        return back()->with('success', "Akun staff {$u->name} dibuat.");
    }

    public function update(Request $r, User $staffUser)
    {
        abort_unless($staffUser->isStaff(), 404);
        $d = $r->validate(['name' => 'required|string|max:100', 'phone' => 'nullable|string|max:30', 'password' => ['nullable', Password::min(8)]]);
        if (empty($d['password'])) unset($d['password']);
        $staffUser->update($d + ['is_active' => $r->boolean('is_active')]);
        return back()->with('success', "Staff {$staffUser->name} diperbarui.");
    }

    public function destroy(User $staffUser)
    {
        abort_unless($staffUser->isStaff(), 404);
        $staffUser->delete();
        return back()->with('success', 'Akun staff dihapus.');
    }
}
