<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('user.profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        // Jika email berubah, status verifikasi harus direset: alamat baru
        // belum terbukti milik user tersebut.
        $emailChanged = $user->email !== $data['email'];

        $user->fill($data);

        if ($emailChanged && config('catlab.email_verification', true)) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged && config('catlab.email_verification', true)) {
            $smtpReady = (bool) config('mail.mailers.smtp.username') && (bool) config('mail.mailers.smtp.password');

            if ($smtpReady) {
                try {
                    $user->sendEmailVerificationNotification();

                    return redirect()->route('verification.notice')
                        ->with('success', 'Email berhasil diubah. Silakan verifikasi alamat email baru Anda.');
                } catch (\Throwable $e) {
                    Log::error('Gagal mengirim email verifikasi setelah ganti email: '.$e->getMessage());
                }
            }

            return redirect()->route('verification.notice')
                ->with('error', 'Email berhasil diubah, tetapi email verifikasi gagal dikirim. Gunakan tombol "Kirim Ulang Email Verifikasi".');
        }

        return redirect()->route('user.profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password berhasil diubah.');
    }
}
