<x-layouts.auth title="Masuk" heading="Masuk ke Akun" subheading="Lanjutkan latihan dan pantau perkembangan tes Anda.">
    @if (session('status'))
        <x-alert type="success" class="mb-5">{{ session('status') }}</x-alert>
    @endif

    @if ($errors->any())
        <x-alert type="error" class="mb-5">
            <ul class="list-inside list-disc space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="form-label">Alamat Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   class="form-input" required autofocus autocomplete="username"
                   placeholder="nama@email.com">
        </div>

        <div>
            <div class="flex items-center justify-between">
                <label for="password" class="form-label">Password</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="mb-1.5 text-xs font-medium text-brand-600 hover:text-brand-700">
                        Lupa password?
                    </a>
                @endif
            </div>
            <input id="password" type="password" name="password"
                   class="form-input" required autocomplete="current-password"
                   placeholder="••••••••">
        </div>

        <label for="remember_me" class="inline-flex items-center gap-2">
            <input id="remember_me" type="checkbox" name="remember"
                   class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
            <span class="text-sm text-slate-600">Ingat saya</span>
        </label>

        <button type="submit" class="btn-brand w-full">
            Masuk
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-brand-600 hover:text-brand-700">Daftar sekarang</a>
    </p>
</x-layouts.auth>
