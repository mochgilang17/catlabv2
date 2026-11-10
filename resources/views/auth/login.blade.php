<x-layouts.auth title="Masuk" heading="MASUK" subheading="Silakan masukkan email dan password Anda">
    @if (session('status'))
        <x-alert type="success" class="mb-5">{{ session('status') }}</x-alert>
    @endif

    @if (session('error'))
        <x-alert type="error" class="mb-5">{{ session('error') }}</x-alert>
    @endif

    @if ($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <div class="flex items-start gap-2">
                <x-icon name="exclamation" class="mt-0.5 h-4 w-4 shrink-0" />
                <ul class="list-inside list-disc space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5" x-data="{ showPw: false }">
        @csrf

        <div>
            <label for="email" class="mb-2 flex items-center gap-2 text-sm font-semibold text-slate-700">
                <x-icon name="user-circle" class="h-4 w-4 text-[#1e3c72]" />
                Email
            </label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   class="w-full rounded-lg border-2 border-slate-200 px-4 py-3 text-sm text-slate-900 transition-all placeholder:text-slate-400 focus:border-[#1e3c72] focus:outline-none focus:ring-2 focus:ring-[#1e3c72]/10"
                   required autofocus autocomplete="username"
                   placeholder="Masukkan email Anda">
        </div>

        <div>
            <label for="password" class="mb-2 flex items-center gap-2 text-sm font-semibold text-slate-700">
                <x-icon name="shield" class="h-4 w-4 text-[#1e3c72]" />
                Password
            </label>
            <div class="relative">
                <input id="password" :type="showPw ? 'text' : 'password'" name="password"
                       class="w-full rounded-lg border-2 border-slate-200 px-4 py-3 pr-12 text-sm text-slate-900 transition-all placeholder:text-slate-400 focus:border-[#1e3c72] focus:outline-none focus:ring-2 focus:ring-[#1e3c72]/10"
                       required autocomplete="current-password"
                       placeholder="Masukkan password">
                <button type="button" @click="showPw = !showPw"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#1e3c72]">
                    <x-icon name="information" class="h-5 w-5" />
                </button>
            </div>
        </div>

        <div class="flex items-center justify-between">
            <label for="remember_me" class="inline-flex items-center gap-2">
                <input id="remember_me" type="checkbox" name="remember"
                       class="rounded border-slate-300 text-[#1e3c72] focus:ring-[#1e3c72]">
                <span class="text-sm text-slate-600">Ingat saya</span>
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-[#1e3c72] hover:underline">
                    Lupa password?
                </a>
            @endif
        </div>

        <button type="submit"
                class="flex w-full items-center justify-center gap-2 rounded-lg px-4 py-3 text-base font-bold text-white shadow-md transition-all hover:-translate-y-0.5 hover:shadow-lg"
                style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
            <x-icon name="logout" class="h-5 w-5" />
            MASUK
        </button>
    </form>

    <x-google-button label="Masuk dengan Google" />

    {{-- Divider --}}
    <div class="relative my-6 text-center">
        <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-slate-200"></div></div>
        <span class="relative bg-white px-3 text-sm text-slate-500">atau</span>
    </div>

    {{-- Register --}}
    <a href="{{ route('register') }}"
       class="flex w-full items-center justify-center gap-2 rounded-lg px-4 py-3 text-base font-bold text-white shadow-md transition-all hover:-translate-y-0.5 hover:shadow-lg"
       style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
        <x-icon name="users" class="h-5 w-5" />
        DAFTAR SEKARANG
    </a>
    <p class="mt-3 text-center text-xs text-slate-500">Belum punya akun? Daftar untuk mendapatkan 5x tes gratis.</p>
</x-layouts.auth>
