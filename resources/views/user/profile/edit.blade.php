<x-layouts.user title="Profil" active="profile">
    <div class="mx-auto max-w-3xl space-y-6">
        <x-page-header title="Profil Saya" subtitle="Kelola informasi akun dan keamanan." />

        @if(session('success'))
            <x-alert type="success" dismissible>{{ session('success') }}</x-alert>
        @endif

        {{-- Info akun --}}
        <div class="card p-6">
            <div class="flex items-center gap-4">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-navy-900 text-xl font-bold text-white">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </span>
                <div>
                    <p class="font-bold text-navy-900">{{ $user->name }}</p>
                    <p class="text-sm text-slate-500">{{ $user->email }}</p>
                </div>
            </div>
            <div class="mt-5 flex flex-wrap gap-4 border-t border-slate-100 pt-5 text-sm">
                <div>
                    <p class="text-slate-500">Kuota tersisa</p>
                    <p class="font-semibold text-navy-900">{{ $user->totalQuotaLeft() }} tes</p>
                </div>
                <div>
                    <p class="text-slate-500">Tes gratis terpakai</p>
                    <p class="font-semibold text-navy-900">{{ $user->free_quota_used }} / {{ $user->free_quota }}</p>
                </div>
                <div>
                    <p class="text-slate-500">Bergabung</p>
                    <p class="font-semibold text-navy-900">{{ $user->created_at->translatedFormat('d M Y') }}</p>
                </div>
            </div>
        </div>

        {{-- Form profil --}}
        <form method="POST" action="{{ route('user.profile.update') }}" class="card p-6">
            @csrf
            @method('PATCH')
            <h2 class="font-semibold text-navy-900">Informasi Akun</h2>

            <div class="mt-5 space-y-4">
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

            <div class="mt-6 flex justify-end">
                <button type="submit" class="btn-brand">Simpan Perubahan</button>
            </div>
        </form>

        {{-- Form password --}}
        <form method="POST" action="{{ route('user.profile.password') }}" class="card p-6">
            @csrf
            @method('PUT')
            <h2 class="font-semibold text-navy-900">Ubah Password</h2>

            <div class="mt-5 space-y-4">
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

            <div class="mt-6 flex justify-end">
                <button type="submit" class="btn-primary">Ubah Password</button>
            </div>
        </form>
    </div>
</x-layouts.user>
