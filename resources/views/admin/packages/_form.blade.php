@props(['package' => null, 'categories' => collect(), 'action', 'method' => 'POST'])

@php
    $selectedCategories = old('category_ids', $package->category_ids ?? []);
    $initialFeatures = old('features', $package->features ?? ['Akses seluruh materi & soal', 'Pembahasan lengkap & sistematis']);
    if (empty($initialFeatures)) {
        $initialFeatures = [''];
    }
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6" x-data="{ features: @js($initialFeatures) }">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card p-6 space-y-5 lg:col-span-2">
            <div>
                <label for="name" class="form-label">Nama Paket <span class="text-red-500">*</span></label>
                <input id="name" type="text" name="name" value="{{ old('name', $package->name ?? '') }}"
                       class="form-input" required placeholder="Contoh: Paket Premium CPNS">
                @error('name') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="description" class="form-label">Deskripsi Singkat</label>
                <textarea id="description" name="description" rows="2" class="form-textarea"
                          placeholder="Deskripsi paket (opsional)">{{ old('description', $package->description ?? '') }}</textarea>
                @error('description') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="price" class="form-label">Harga Paket (Rp) <span class="text-red-500">*</span></label>
                    <input id="price" type="number" name="price" min="0" step="100"
                           value="{{ old('price', $package->price ?? '') }}" class="form-input" required>
                    @error('price') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="quota" class="form-label">Jumlah Kuota Tes <span class="text-red-500">*</span></label>
                    <input id="quota" type="number" name="quota" min="1"
                           value="{{ old('quota', $package->quota ?? '') }}" class="form-input" required>
                    @error('quota') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="valid_days" class="form-label">Masa Berlaku (hari)</label>
                    <input id="valid_days" type="number" name="valid_days" min="0"
                           value="{{ old('valid_days', $package->valid_days ?? 0) }}" class="form-input">
                    <p class="mt-1 text-xs text-slate-400">Isi 0 untuk tanpa batas waktu.</p>
                    @error('valid_days') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Input Benefit / Fasilitas Custom --}}
            <div class="border-t border-slate-100 pt-5">
                <div class="flex items-center justify-between">
                    <div>
                        <label class="form-label font-bold text-navy-900">Daftar Benefit / Fasilitas Paket</label>
                        <p class="text-xs text-slate-400">Tambahkan poin keunggulan yang didapatkan pembeli.</p>
                    </div>
                    <button type="button" class="btn-secondary btn-sm" @click="features.push('')">
                        + Tambah Benefit
                    </button>
                </div>

                <div class="mt-4 space-y-3">
                    <template x-for="(feat, index) in features" :key="index">
                        <div class="flex items-center gap-2">
                            <input type="text" :name="`features[${index}]`" x-model="features[index]"
                                   class="form-input text-sm" placeholder="Contoh: Akses Soal TWK, TIU, TKP Lengkap">
                            <button type="button" @click="features.splice(index, 1)" class="p-2 text-slate-400 hover:text-red-600" x-show="features.length > 1">
                                <x-icon name="trash" class="h-4 w-4" />
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card p-6 space-y-5">
                <div>
                    <label class="form-label">Kategori Soal Terakses</label>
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

                <label class="flex items-center gap-3">
                    <input type="checkbox" name="coming_soon" value="1"
                           class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                           {{ old('coming_soon', $package->coming_soon ?? false) ? 'checked' : '' }}>
                    <span class="text-sm font-medium text-slate-700">Tandai sebagai Coming Soon</span>
                </label>
            </div>

            <div class="flex flex-col gap-3">
                <button type="submit" class="btn-brand w-full">{{ $package ? 'Simpan Perubahan' : 'Simpan Paket' }}</button>
                <a href="{{ route('admin.packages.index') }}" class="btn-secondary w-full">Batal</a>
            </div>
        </div>
    </div>
</form>
