<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('user.dashboard', absolute: false));
        }

        // Jangan biarkan error 500 bila SMTP belum dikonfigurasi.
        $smtpReady = (bool) config('mail.mailers.smtp.username') && (bool) config('mail.mailers.smtp.password');

        if (! $smtpReady) {
            return back()->with('error', 'Pengiriman email belum dikonfigurasi (MAIL_USERNAME/MAIL_PASSWORD di .env). Silakan hubungi admin.');
        }

        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim ulang email verifikasi: '.$e->getMessage());

            return back()->with('error', 'Email verifikasi gagal dikirim. Periksa konfigurasi SMTP lalu coba lagi.');
        }

        return back()->with('status', 'verification-link-sent');
    }
}
