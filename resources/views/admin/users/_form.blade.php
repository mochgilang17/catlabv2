@props(['user' => null, 'action', 'method' => 'POST'])

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="card max-w-2xl p-6 space-y-5">
        <div>
            <label for="name" class="form-label">Nama Lengkap <span class="text-red-500">*</span></label>
            <input id="name" type="text" name="name" value="{{ old('name', $user->name ?? '') }}" class="form-input" required>
            @error('name') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="form-label">Alamat Email <span class="text-red-500">*</span></label>
            <input id="email" type="email" name="email" value="{{ old('email', $user->email ?? '') }}" class="form-input" required>
            @error('email') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="phone" class="form-label">No. WhatsApp</label>
            <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone ?? '') }}" class="form-input">
            @error('phone') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="role" class="form-label">Role <span class="text-red-500">*</span></label>
                <select id="role" name="role" class="form-select" required>
                    <option value="user" {{ old('role', $user->role ?? 'user') === 'user' ? 'selected' : '' }}>User</option>
                    <option value="admin" {{ old('role', $user->role ?? '') === 'admin' ? 'selected' : '' }}>Admin</option>
                </select>
                @error('role') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div class="flex items-end">
                <label class="flex items-center gap-3">
                    <input type="checkbox" name="is_active" value="1"
                           class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                           {{ old('is_active', $user->is_active ?? true) ? 'checked' : '' }}>
                    <span class="text-sm font-medium text-slate-700">Akun aktif</span>
                </label>
            </div>
        </div>

        <div>
            <label for="password" class="form-label">
                Password
                @if($user)
                    <span class="text-slate-400">(biarkan kosong jika tidak diubah)</span>
                @else
                    <span class="text-red-500">*</span>
                @endif
            </label>
            <input id="password" type="password" name="password" class="form-input" {{ $user ? '' : 'required' }} autocomplete="new-password">
            <p class="mt-1.5 text-xs text-slate-400">Minimal 8 karakter.</p>
            @error('password') <p class="form-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="flex max-w-2xl justify-end gap-3">
        <a href="{{ route('admin.users.index') }}" class="btn-secondary">Batal</a>
        <button type="submit" class="btn-brand">{{ $user ? 'Simpan Perubahan' : 'Simpan User' }}</button>
    </div>
</form>
