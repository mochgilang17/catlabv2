<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'role' => User::ROLE_USER,
            'free_quota' => (int) setting('free_quota', config('catlab.free_quota', 5)),
            'free_quota_used' => 0,
            'is_active' => true,
        ]);

        // Kirim email verifikasi hanya bila fitur verifikasi email aktif
        // dan SMTP sudah dikonfigurasi. Jangan pernah menggagalkan pendaftaran.
        $verificationActive = (bool) config('catlab.email_verification', true);
        $smtpReady = (bool) config('mail.mailers.smtp.username') && (bool) config('mail.mailers.smtp.password');

        if (! $verificationActive) {
            // Verifikasi email dimatikan: akun langsung dianggap terverifikasi.
            $user->forceFill(['email_verified_at' => now()])->save();
        } elseif (! $smtpReady) {
            Log::warning('Email verifikasi tidak dikirim: MAIL_USERNAME/MAIL_PASSWORD belum diisi di .env');
            session()->flash('error', 'Akun berhasil dibuat, tetapi pengiriman email belum dikonfigurasi (MAIL_USERNAME/MAIL_PASSWORD di .env). Hubungi admin atau gunakan tombol "Kirim Ulang Email Verifikasi" setelah konfigurasi selesai.');
        } else {
            try {
                event(new Registered($user));
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim email verifikasi: '.$e->getMessage());
                session()->flash('error', 'Akun berhasil dibuat, tetapi email verifikasi gagal dikirim. Silakan gunakan tombol "Kirim Ulang Email Verifikasi".');
            }
        }

        Auth::login($user);

        return redirect(route('user.dashboard', absolute: false));
    }
}
