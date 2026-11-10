<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect()->route('login')
                ->with('error', 'Login Google belum dikonfigurasi (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET kosong).');
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            Log::warning('Login Google gagal: '.$e->getMessage());

            return redirect()->route('login')->with('error', 'Login Google dibatalkan atau gagal. Silakan coba lagi.');
        }

        // Cocokkan dulu lewat google_id, lalu lewat email (akun lama yang mendaftar manual).
        $user = User::where('google_id', $google->getId())->first()
            ?? User::where('email', $google->getEmail())->first();

        if ($user) {
            $user->forceFill([
                'google_id' => $google->getId(),
                'avatar' => $user->avatar ?: $google->getAvatar(),
                // Email Google sudah terverifikasi Google.
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        } else {
            $user = User::create([
                'name' => $google->getName() ?: ($google->getNickname() ?: 'Pengguna Google'),
                'email' => $google->getEmail(),
                'google_id' => $google->getId(),
                'avatar' => $google->getAvatar(),
                // Akun Google tidak punya password; isi acak agar kolom password tetap terisi.
                'password' => Hash::make(Str::random(40)),
                'role' => User::ROLE_USER,
                'free_quota' => (int) setting('free_quota', config('catlab.free_quota', 5)),
                'free_quota_used' => 0,
                'is_active' => true,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
        }

        if (! $user->is_active) {
            return redirect()->route('login')->with('error', 'Akun ini sedang dinonaktifkan. Hubungi admin.');
        }

        Auth::login($user, remember: true);
        request()->session()->regenerate();

        return redirect()->intended(route('user.dashboard', absolute: false));
    }
}
