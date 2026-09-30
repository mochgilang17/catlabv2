<x-layouts.auth title="Daftar" heading="Buat Akun Baru" subheading="Dapatkan 5 kali kesempatan tes gratis setelah mendaftar.">
    @if ($errors->any())
        <x-alert type="error" class="mb-5">
            <ul class="list-inside list-disc space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <div>
            <label for="name" class="form-label">Nama Lengkap</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}"
                   class="form-input" required autofocus autocomplete="name"
                   placeholder="Nama lengkap Anda">
        </div>

        <div>
            <label for="email" class="form-label">Alamat Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   class="form-input" required autocomplete="username"
                   placeholder="nama@email.com">
        </div>

        <div>
            <label for="phone" class="form-label">No. WhatsApp <span class="text-slate-400">(opsional)</span></label>
            <input id="phone" type="text" name="phone" value="{{ old('phone') }}"
                   class="form-input" autocomplete="tel"
                   placeholder="08xxxxxxxxxx">
        </div>

        <div>
            <label for="password" class="form-label">Password</label>
            <input id="password" type="password" name="password"
                   class="form-input" required autocomplete="new-password"
                   placeholder="Minimal 8 karakter">
        </div>

        <div>
            <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
            <input id="password_confirmation" type="password" name="password_confirmation"
                   class="form-input" required autocomplete="new-password"
                   placeholder="Ulangi password">
        </div>

        <button type="submit" class="btn-brand w-full">
            Daftar & Mulai Gratis
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-700">Masuk</a>
    </p>
</x-layouts.auth>
