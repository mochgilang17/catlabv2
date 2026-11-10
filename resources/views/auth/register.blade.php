<x-layouts.auth title="Daftar" heading="DAFTAR AKUN" subheading="Buat akun untuk mulai latihan tryout CAT CPNS">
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

    <div class="mb-5 rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
        <div class="flex items-center gap-2">
            <x-icon name="trophy" class="h-4 w-4 shrink-0" />
            <span>Pengguna baru mendapat <strong>5 kali tes gratis</strong>!</span>
        </div>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4" x-data="{ showPw: false }">
        @csrf

        <div>
            <label for="name" class="mb-2 flex items-center gap-2 text-sm font-semibold text-slate-700">
                <x-icon name="user-circle" class="h-4 w-4 text-[#1e3c72]" /> Nama Lengkap
            </label>
            <input id="name" type="text" name="name" value="{{ old('name') }}"
                   class="w-full rounded-lg border-2 border-slate-200 px-4 py-3 text-sm text-slate-900 transition-all placeholder:text-slate-400 focus:border-[#1e3c72] focus:outline-none focus:ring-2 focus:ring-[#1e3c72]/10"
                   required autofocus autocomplete="name" placeholder="Nama lengkap Anda">
            <p class="mt-1.5 flex items-start gap-1.5 text-xs text-amber-600">
                <x-icon name="exclamation" class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                <span>Isi sesuai <strong>nama di KTP</strong>. Nama akan digunakan pada sertifikat &amp; hasil tes.</span>
            </p>
        </div>

        <div>
            <label for="email" class="mb-2 flex items-center gap-2 text-sm font-semibold text-slate-700">
                <x-icon name="mail" class="h-4 w-4 text-[#1e3c72]" /> Email
            </label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   class="w-full rounded-lg border-2 border-slate-200 px-4 py-3 text-sm text-slate-900 transition-all placeholder:text-slate-400 focus:border-[#1e3c72] focus:outline-none focus:ring-2 focus:ring-[#1e3c72]/10"
                   required autocomplete="username" placeholder="nama@email.com">
        </div>

        <div>
            <label for="phone" class="mb-2 flex items-center gap-2 text-sm font-semibold text-slate-700">
                <x-icon name="whatsapp" class="h-4 w-4 text-[#1e3c72]" /> No. WhatsApp <span class="font-normal text-slate-400">(opsional)</span>
            </label>
            <input id="phone" type="text" name="phone" value="{{ old('phone') }}"
                   class="w-full rounded-lg border-2 border-slate-200 px-4 py-3 text-sm text-slate-900 transition-all placeholder:text-slate-400 focus:border-[#1e3c72] focus:outline-none focus:ring-2 focus:ring-[#1e3c72]/10"
                   autocomplete="tel" placeholder="08xxxxxxxxxx">
        </div>

        <div>
            <label for="password" class="mb-2 flex items-center gap-2 text-sm font-semibold text-slate-700">
                <x-icon name="shield" class="h-4 w-4 text-[#1e3c72]" /> Password
            </label>
            <div class="relative">
                <input id="password" :type="showPw ? 'text' : 'password'" name="password"
                       class="w-full rounded-lg border-2 border-slate-200 px-4 py-3 pr-12 text-sm text-slate-900 transition-all placeholder:text-slate-400 focus:border-[#1e3c72] focus:outline-none focus:ring-2 focus:ring-[#1e3c72]/10"
                       required autocomplete="new-password" placeholder="Minimal 8 karakter">
                <button type="button" @click="showPw = !showPw"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#1e3c72]">
                    <x-icon name="information" class="h-5 w-5" />
                </button>
            </div>
        </div>

        <div>
            <label for="password_confirmation" class="mb-2 flex items-center gap-2 text-sm font-semibold text-slate-700">
                <x-icon name="shield" class="h-4 w-4 text-[#1e3c72]" /> Konfirmasi Password
            </label>
            <input id="password_confirmation" type="password" name="password_confirmation"
                   class="w-full rounded-lg border-2 border-slate-200 px-4 py-3 text-sm text-slate-900 transition-all placeholder:text-slate-400 focus:border-[#1e3c72] focus:outline-none focus:ring-2 focus:ring-[#1e3c72]/10"
                   required autocomplete="new-password" placeholder="Ulangi password">
        </div>

        <button type="submit"
                class="flex w-full items-center justify-center gap-2 rounded-lg px-4 py-3 text-base font-bold text-white shadow-md transition-all hover:-translate-y-0.5 hover:shadow-lg"
                style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
            <x-icon name="users" class="h-5 w-5" />
            DAFTAR AKUN
        </button>

        <p class="text-center text-xs leading-relaxed text-slate-500">
            Setelah mendaftar, kami akan mengirim tautan verifikasi ke email Anda.
            Pastikan alamat email aktif sebelum melanjutkan.
        </p>
    </form>

    <x-google-button label="Daftar dengan Google" />

    <div class="relative my-6 text-center">
        <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-slate-200"></div></div>
        <span class="relative bg-white px-3 text-sm text-slate-500">atau</span>
    </div>

    <a href="{{ route('login') }}"
       class="flex w-full items-center justify-center gap-2 rounded-lg border-2 border-[#1e3c72] px-4 py-3 text-base font-bold text-[#1e3c72] transition-all hover:bg-[#1e3c72] hover:text-white">
        <x-icon name="logout" class="h-5 w-5" />
        MASUK
    </a>
</x-layouts.auth>
