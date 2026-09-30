@props(['category' => null, 'parents' => collect(), 'action', 'method' => 'POST'])

@php
    $defaultParent = old('parent_id', $category->parent_id ?? request('parent'));
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="card p-6 space-y-5">
        <div>
            <label for="name" class="form-label">Nama Kategori <span class="text-red-500">*</span></label>
            <input id="name" type="text" name="name" value="{{ old('name', $category->name ?? '') }}"
                   class="form-input" required placeholder="Contoh: TWK, Nasionalisme">
            @error('name') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="parent_id" class="form-label">Induk Kategori</label>
            <select id="parent_id" name="parent_id" class="form-select">
                <option value="">— Kategori Utama (tanpa induk) —</option>
                @foreach($parents as $parent)
                    <option value="{{ $parent->id }}" {{ (string) $defaultParent === (string) $parent->id ? 'selected' : '' }}>
                        {{ $parent->name }}
                    </option>
                @endforeach
            </select>
            <p class="mt-1.5 text-xs text-slate-400">Pilih induk untuk menjadikan ini subkategori.</p>
            @error('parent_id') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="scoring_type" class="form-label">Skema Penilaian <span class="text-red-500">*</span></label>
            <select id="scoring_type" name="scoring_type" class="form-select" required>
                <option value="correct" {{ old('scoring_type', $category->scoring_type ?? 'correct') === 'correct' ? 'selected' : '' }}>
                    Pilihan Ganda (satu jawaban benar)
                </option>
                <option value="weighted" {{ old('scoring_type', $category->scoring_type ?? '') === 'weighted' ? 'selected' : '' }}>
                    Berbobot (nilai per opsi, seperti TKP)
                </option>
            </select>
            @error('scoring_type') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="description" class="form-label">Deskripsi</label>
            <textarea id="description" name="description" rows="3" class="form-textarea"
                      placeholder="Deskripsi singkat kategori (opsional)">{{ old('description', $category->description ?? '') }}</textarea>
            @error('description') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="order" class="form-label">Urutan Tampil</label>
                <input id="order" type="number" name="order" min="0" value="{{ old('order', $category->order ?? 0) }}" class="form-input">
                @error('order') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div class="flex items-end">
                <label class="flex items-center gap-3">
                    <input type="checkbox" name="is_active" value="1"
                           class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                           {{ old('is_active', $category->is_active ?? true) ? 'checked' : '' }}>
                    <span class="text-sm font-medium text-slate-700">Aktifkan kategori</span>
                </label>
            </div>
        </div>
    </div>

    <div class="flex justify-end gap-3">
        <a href="{{ route('admin.categories.index') }}" class="btn-secondary">Batal</a>
        <button type="submit" class="btn-brand">{{ $category ? 'Simpan Perubahan' : 'Simpan Kategori' }}</button>
    </div>
</form>
