<x-layouts.user title="Profil Saya">
    <div class="mb-6">
        <a href="{{ route('user.dashboard') }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#1e3c72] hover:underline">
            <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Dashboard
        </a>
    </div>

    <div class="mb-8">
        <h2 class="flex items-center gap-2 text-2xl font-bold text-[#1e3c72]">
            <x-icon name="user-circle" class="h-7 w-7" /> Profil Saya
        </h2>
        <p class="mt-1 text-slate-600">Kelola informasi akun dan keamanan Anda.</p>
    </div>

    @if(session('success'))
        <x-alert type="success" dismissible class="mb-6">{{ session('success') }}</x-alert>
    @endif

    {{-- Info Akun --}}
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col items-center gap-4 sm:flex-row">
            <span class="flex h-16 w-16 items-center justify-center rounded-full text-2xl font-bold text-white" style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </span>
            <div class="text-center sm:text-left">
                <p class="text-lg font-bold text-slate-800">{{ $user->name }}</p>
                <p class="text-sm text-slate-500">{{ $user->email }}</p>
            </div>
            <div class="ml-auto grid grid-cols-3 gap-4 text-center">
                <div>
                    <p class="text-xs text-slate-500">Kuota</p>
                    <p class="text-xl font-bold text-[#1e3c72]">{{ $user->totalQuotaLeft() }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Tes Gratis</p>
                    <p class="text-xl font-bold text-[#1e3c72]">{{ $user->free_quota_used }}/{{ $user->free_quota }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Bergabung</p>
                    <p class="text-sm font-bold text-[#1e3c72]">{{ $user->created_at->translatedFormat('d M Y') }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Form Profil --}}
        <form method="POST" action="{{ route('user.profile.update') }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            @method('PATCH')
            <h3 class="mb-5 flex items-center gap-2 font-bold text-[#1e3c72]">
                <x-icon name="user-circle" class="h-5 w-5" /> Informasi Akun
            </h3>

            <div class="space-y-4">
                <div>
                    <label for="name" class="form-label">Nama Lengkap</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" class="form-input" required>
                    @error('name') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email" class="form-label">Alamat Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" class="form-input" required>
                    @error('email') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="phone" class="form-label">No. WhatsApp</label>
                    <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="form-input">
                    @error('phone') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-6">
                <button type="submit" class="w-full rounded-lg px-4 py-2.5 text-sm font-bold text-white shadow-sm"
                        style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
                    Simpan Perubahan
                </button>
            </div>
        </form>

        {{-- Form Password --}}
        <form method="POST" action="{{ route('user.profile.password') }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')
            <h3 class="mb-5 flex items-center gap-2 font-bold text-[#1e3c72]">
                <x-icon name="shield" class="h-5 w-5" /> Ubah Password
            </h3>

            <div class="space-y-4">
                <div>
                    <label for="current_password" class="form-label">Password Saat Ini</label>
                    <input id="current_password" type="password" name="current_password" class="form-input" required autocomplete="current-password">
                    @error('current_password') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="new_password" class="form-label">Password Baru</label>
                    <input id="new_password" type="password" name="password" class="form-input" required autocomplete="new-password">
                    @error('password') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="form-label">Konfirmasi Password Baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" class="form-input" required autocomplete="new-password">
                </div>
            </div>

            <div class="mt-6">
                <button type="submit" class="w-full rounded-lg border-2 border-[#1e3c72] px-4 py-2.5 text-sm font-bold text-[#1e3c72] transition-colors hover:bg-[#1e3c72] hover:text-white">
                    Ubah Password
                </button>
            </div>
        </form>
    </div>
</x-layouts.user>
