<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());
            // Batas kedua per email: mencegah brute-force walau IP dipalsukan.
            RateLimiter::hit($this->emailThrottleKey(), 3600);

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        // Tolak akun yang dinonaktifkan
        if (Auth::user() && ! Auth::user()->is_active) {
            Auth::guard('web')->logout();

            throw ValidationException::withMessages([
                'email' => 'Akun Anda telah dinonaktifkan oleh administrator.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        RateLimiter::clear($this->emailThrottleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * Dua lapis pembatas:
     *  1. per kombinasi email + IP  -> 5 percobaan
     *  2. per email (tanpa IP)      -> 20 percobaan / jam
     * Lapis kedua membuat brute-force tetap terbatas walaupun penyerang
     * memalsukan header X-Forwarded-For.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        foreach ([$this->throttleKey(), $this->emailThrottleKey()] as $key) {
            $maxAttempts = $key === $this->throttleKey() ? 5 : 20;

            if (! RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                continue;
            }

            event(new Lockout($this));

            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'email' => trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => ceil($seconds / 60),
                ]),
            ]);
        }
    }

    /**
     * Rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }

    /**
     * Kunci pembatas global per email (tanpa IP).
     */
    public function emailThrottleKey(): string
    {
        return 'login-email:'.Str::transliterate(Str::lower($this->string('email')));
    }
}
