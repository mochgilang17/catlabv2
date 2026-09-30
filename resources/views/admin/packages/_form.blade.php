@props(['package' => null, 'categories' => collect(), 'action', 'method' => 'POST'])

@php
    $selectedCategories = old('category_ids', $package->category_ids ?? []);
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card p-6 space-y-5 lg:col-span-2">
            <div>
                <label for="name" class="form-label">Nama Paket <span class="text-red-500">*</span></label>
                <input id="name" type="text" name="name" value="{{ old('name', $package->name ?? '') }}"
                       class="form-input" required placeholder="Contoh: Paket Starter">
                @error('name') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="description" class="form-label">Deskripsi</label>
                <textarea id="description" name="description" rows="3" class="form-textarea"
                          placeholder="Deskripsi paket (opsional)">{{ old('description', $package->description ?? '') }}</textarea>
                @error('description') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-3">
                <div>
                    <label for="price" class="form-label">Harga (Rp) <span class="text-red-500">*</span></label>
                    <input id="price" type="number" name="price" min="0" step="100"
                           value="{{ old('price', $package->price ?? '') }}" class="form-input" required>
                    @error('price') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="quota" class="form-label">Kuota Tes <span class="text-red-500">*</span></label>
                    <input id="quota" type="number" name="quota" min="1"
                           value="{{ old('quota', $package->quota ?? '') }}" class="form-input" required>
                    @error('quota') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="valid_days" class="form-label">Masa Berlaku (hari) <span class="text-red-500">*</span></label>
                    <input id="valid_days" type="number" name="valid_days" min="1"
                           value="{{ old('valid_days', $package->valid_days ?? 30) }}" class="form-input" required>
                    @error('valid_days') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card p-6 space-y-5">
                <div>
                    <label class="form-label">Kategori yang Dapat Diakses</label>
                    <p class="mb-3 text-xs text-slate-400">Kosongkan untuk memberikan akses ke semua kategori.</p>
                    <div class="space-y-2">
                        @foreach($categories as $cat)
                            <label class="flex items-center gap-2.5">
                                <input type="checkbox" name="category_ids[]" value="{{ $cat->id }}"
                                       class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                                       {{ in_array($cat->id, $selectedCategories) ? 'checked' : '' }}>
                                <span class="text-sm text-slate-700">{{ $cat->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="order" class="form-label">Urutan Tampil</label>
                    <input id="order" type="number" name="order" min="0" value="{{ old('order', $package->order ?? 0) }}" class="form-input">
                </div>

                <label class="flex items-center gap-3">
                    <input type="checkbox" name="is_active" value="1"
                           class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                           {{ old('is_active', $package->is_active ?? true) ? 'checked' : '' }}>
                    <span class="text-sm font-medium text-slate-700">Aktifkan paket</span>
                </label>
            </div>

            <div class="flex flex-col gap-3">
                <button type="submit" class="btn-brand w-full">{{ $package ? 'Simpan Perubahan' : 'Simpan Paket' }}</button>
                <a href="{{ route('admin.packages.index') }}" class="btn-secondary w-full">Batal</a>
            </div>
        </div>
    </div>
</form>
