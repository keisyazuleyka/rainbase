<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function loginForm() { return view('auth.login'); }
    public function registerForm() { return view('auth.register'); }

    public function login(Request $r)
    {
        $cred = $r->validate(['email' => 'required|email', 'password' => 'required']);
        if (! Auth::attempt($cred + ['is_active' => true], $r->boolean('remember'))) {
            $msg = 'Email atau kata sandi salah, atau akun dinonaktifkan.';
            if ($r->expectsJson()) return response()->json(['errors' => ['email' => [$msg]]], 422);
            return back()->withInput($r->only('email'))->withErrors(['email' => $msg]);
        }
        $r->session()->regenerate();
        $user = $r->user();
        $target = $r->input('redirect') ?: ($user->isCustomer() ? url()->previous() : $user->homeRoute());
        if (! $user->isCustomer()) $target = $user->homeRoute();

        if ($r->expectsJson()) {
            return response()->json(['message' => 'Berhasil masuk.', 'redirect' => $target]);
        }
        return redirect()->intended($user->isCustomer() ? route('home') : $user->homeRoute());
    }

    public function register(Request $r)
    {
        $data = $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'phone' => ['required', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], ['phone.regex' => 'Nomor WhatsApp tidak valid (contoh: 081234567890).']);

        $user = new User($data);
        $user->role = User::CUSTOMER;
        $user->save();

        Auth::login($user);
        $r->session()->regenerate();
        $target = $r->input('redirect') ?: route('home');

        if ($r->expectsJson()) {
            return response()->json(['message' => 'Akun berhasil dibuat.', 'redirect' => $target]);
        }
        return redirect()->intended(route('home'))->with('success', 'Akun berhasil dibuat. Selamat datang di Rainbase Outdoor!');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('home');
    }

    public function socialRedirect(string $provider, Request $r)
    {
        $cfg = config("services.{$provider}");
        if (empty($cfg['client_id']) || empty($cfg['client_secret'])) {
            return back()->with('error', 'Login dengan '.ucfirst($provider).' belum dikonfigurasi pada environment saat ini.');
        }
        if ($r->filled('redirect')) {
            session(['oauth_redirect' => $r->input('redirect')]);
        }
        return Socialite::driver($provider)->redirect();
    }

    public function socialCallback(string $provider)
    {
        $cfg = config("services.{$provider}");
        if (empty($cfg['client_id']) || empty($cfg['client_secret'])) {
            return redirect()->route('login')->with('error', 'Login dengan '.ucfirst($provider).' belum dikonfigurasi.');
        }
        try {
            $social = Socialite::driver($provider)->user();
        } catch (\Throwable) {
            return redirect()->route('login')->with('error', 'Autentikasi '.ucfirst($provider).' dibatalkan atau gagal.');
        }

        $user = User::where('email', $social->getEmail())->first();
        if (! $user) {
            $user = new User([
                'name' => $social->getName() ?: explode('@', (string) $social->getEmail())[0],
                'email' => $social->getEmail(),
                'password' => Str::random(24),
            ]);
            $user->role = User::CUSTOMER;
            $user->oauth_provider = $provider;
            $user->oauth_id = $social->getId();
            $user->email_verified_at = now();
            $user->save();
        }

        if (! $user->is_active) {
            return redirect()->route('login')->with('error', 'Akun Anda dinonaktifkan.');
        }

        Auth::login($user, true);
        request()->session()->regenerate();
        $target = session()->pull('oauth_redirect', $user->isCustomer() ? route('home') : $user->homeRoute());
        return redirect()->to($target);
    }
}
