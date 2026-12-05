@props(['examSet' => null, 'questions' => collect(), 'action', 'method' => 'POST'])

@php
    $selected = collect(old('question_ids', $examSet && $examSet->relationLoaded('examSetQuestions') ? $examSet->examSetQuestions->pluck('question_id')->all() : []))
        ->map(fn ($id) => (int) $id)
        ->all();
    $selectedPackages = collect(session()->hasOldInput() ? old('package_ids', []) : $examSet?->packages->modelKeys())
        ->map(fn ($id) => (int) $id)
        ->all();
    $totalQuestions = $questions->flatten()->count();
@endphp

<form method="POST" action="{{ $action }}" class="mt-6 space-y-6">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="card space-y-5 p-6">
        <div>
            <label for="name" class="form-label">Nama Paket Soal <span class="text-red-500">*</span></label>
            <input id="name" type="text" name="name" value="{{ old('name', $examSet->name ?? '') }}"
                   class="form-input" required placeholder="Contoh: Paket Soal 1">
            @error('name') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="description" class="form-label">Deskripsi</label>
            <textarea id="description" name="description" rows="2" class="form-textarea"
                      placeholder="Keterangan singkat paket soal (opsional)">{{ old('description', $examSet->description ?? '') }}</textarea>
            @error('description') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="order" class="form-label">Urutan Tampil</label>
                <input id="order" type="number" name="order" min="0"
                       value="{{ old('order', $examSet->order ?? 0) }}" class="form-input">
                @error('order') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div class="flex items-end">
                <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                           @checked(old('is_active', $examSet->is_active ?? true))>
                    Aktifkan paket soal ini
                </label>
            </div>
        </div>
    </div>

    <div class="card space-y-5 p-6">
        <div>
            <h2 class="font-semibold text-navy-900">Akses &amp; Paket</h2>
            <p class="mt-1 text-sm text-slate-500">Atur apakah paket soal ini gratis, dan paket jual mana yang membukanya.</p>
        </div>

        <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-700">
            <input type="checkbox" name="is_free" value="1" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                   @checked(old('is_free', $examSet->is_free ?? false))>
            Paket soal ini GRATIS untuk semua user
        </label>

        <fieldset aria-describedby="package-ids-help">
            <legend class="form-label">Dibuka oleh Paket Jual</legend>
            <p id="package-ids-help" class="mb-2 text-sm text-slate-500">Centang satu atau beberapa paket jual. Pengguna cukup memiliki salah satu paket yang dipilih. Jika akses gratis aktif, pilihan ini tetap tersimpan.</p>
            <div class="max-h-48 space-y-1 overflow-y-auto rounded-lg border border-slate-200 p-2">
                @forelse($packages as $package)
                    <label class="flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                        <input type="checkbox" name="package_ids[]" value="{{ $package->id }}"
                               class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                               @checked(in_array($package->id, $selectedPackages, true))>
                        <span>{{ $package->name }}</span>
                    </label>
                @empty
                    <p class="px-3 py-2 text-sm text-slate-500">Belum ada paket jual.</p>
                @endforelse
            </div>
            @error('package_ids') <p class="form-error">{{ $message }}</p> @enderror
            @error('package_ids.*') <p class="form-error">{{ $message }}</p> @enderror
        </fieldset>
    </div>

    @php
        $categoryNames = $questions->keys()->all();
        $flatQuestions = $questions->flatten();
        $questionData = $flatQuestions->mapWithKeys(fn ($question) => [
            $question->id => [
                'text' => mb_strtolower($question->question_text),
                'category' => $question->category?->name ?? 'Tanpa Kategori',
                'subcategory' => $question->subcategory?->name ?? 'Tanpa Subkategori',
                'scoring' => $question->isWeighted() ? 'weighted' : 'correct',
                'meta' => array_values(array_filter([$question->subcategory?->name ?? null])),
                'used' => ! empty($question->used_in_sets ?? []),
            ],
        ])->all();
        $availableCount = $flatQuestions->filter(fn ($q) => empty($q->used_in_sets))->count();
        $usedCount = $totalQuestions - $availableCount;
    @endphp

    <div class="card p-6"
         x-data="{
             filter: '',
             categories: [],
             subcategories: [],
             scorings: [],
             avails: [],
             selectAllVisible: {{ count($selected) === $totalQuestions && $totalQuestions > 0 ? 'true' : 'false' }},
             selected: {{ Illuminate\Support\Js::from($selected) }},
             data: @js($questionData),
             matchesById(id) {
                 const q = this.filter.toLowerCase();
                 const row = this.data[id];
                 if (!row) return false;
                 const byAvail = this.avails.length === 0 || this.avails.includes(row.used ? 'used' : 'available');
                 if (!byAvail) return false;
                 if (this.categories.length && !this.categories.includes(row.category)) return false;
                 if (this.subcategories.length && !this.subcategories.includes(row.subcategory)) return false;
                 if (this.scorings.length && !this.scorings.includes(row.scoring)) return false;
                 if (q === '') return true;
                 return row.text.includes(q) || row.meta.some(s => s.toLowerCase().includes(q));
             },
             subcategoryOptions() {
                 const names = Object.values(this.data)
                     .filter(row => this.categories.length === 0 || this.categories.includes(row.category))
                     .map(row => row.subcategory);
                 return [...new Set(names)].sort();
             },
             toggleValue(list, value) {
                 const index = list.indexOf(value);
                 if (index === -1) {
                     list.push(value);
                 } else {
                     list.splice(index, 1);
                 }
             },
             resetFilters() {
                 this.filter = '';
                 this.categories = [];
                 this.subcategories = [];
                 this.scorings = [];
                 this.avails = [];
             },
             visibleIds() {
                 return Object.keys(this.data).filter(id => this.matchesById(Number(id)));
             },
             isVisible(id) {
                 return this.matchesById(Number(id));
             },
             toggleAllVisible() {
                 const ids = this.visibleIds();
                 if (this.selectAllVisible) {
                     this.selected = Array.from(new Set([...this.selected, ...ids.map(Number)]));
                 } else {
                     const remove = new Set(ids.map(Number));
                     this.selected = this.selected.filter(id => !remove.has(id));
                 }
             },
             selectByFilter() {
                 this.selected = Array.from(new Set([...this.selected, ...this.visibleIds().map(Number)]));
             },
             deselectByFilter() {
                 const remove = new Set(this.visibleIds().map(Number));
                 this.selected = this.selected.filter(id => !remove.has(id));
             },
             isSelected(id) {
                 return this.selected.includes(Number(id));
             }
         }">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="font-semibold text-navy-900">Pilih Soal</h2>
                <p class="mt-1 text-sm text-slate-500">Centang soal yang menjadi anggota paket. Urutan mengikuti urutan menampilkan.</p>
            </div>
            <span class="badge-brand">
                <span x-text="selected.length">{{ count($selected) }}</span> dipilih dari {{ $totalQuestions }} soal
            </span>
        </div>

        @if($totalQuestions === 0)
            <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                Belum ada soal aktif. Tambahkan soal terlebih dahulu di menu Soal.
            </div>
        @else
            {{-- Filter --}}
            <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div class="lg:col-span-2">
                    <label for="filter-text" class="form-label">Cari Soal</label>
                    <input id="filter-text" type="search" x-model="filter" class="form-input" placeholder="Kata kunci soal...">
                </div>
                <div>
                    <span class="form-label">Kategori Utama</span>
                    <div class="space-y-2 rounded-lg border border-slate-200 p-3">
                        @foreach($categoryNames as $name)
                            <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" value="{{ $name }}" @change="toggleValue(categories, '{{ addslashes($name) }}')" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                {{ $name }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <span class="form-label">Subkategori</span>
                    <div class="max-h-36 space-y-2 overflow-y-auto rounded-lg border border-slate-200 p-3">
                        <template x-for="name in subcategoryOptions()" :key="name">
                            <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" :value="name" @change="toggleValue(subcategories, name)" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                <span x-text="name"></span>
                            </label>
                        </template>
                    </div>
                </div>
                <div>
                    <span class="form-label">Tipe Soal</span>
                    <div class="space-y-2 rounded-lg border border-slate-200 p-3">
                        <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" value="correct" @change="toggleValue(scorings, 'correct')" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            Pilihan ganda
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" value="weighted" @change="toggleValue(scorings, 'weighted')" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            Berbobot
                        </label>
                    </div>
                </div>
                <div>
                    <span class="form-label">Ketersediaan</span>
                    <div class="space-y-2 rounded-lg border border-slate-200 p-3">
                        <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" value="available" @change="toggleValue(avails, 'available')" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            Belum dipakai ({{ $availableCount }})
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" value="used" @change="toggleValue(avails, 'used')" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            Sudah dipakai ({{ $usedCount }})
                        </label>
                    </div>
                </div>
            </div>
            <button type="button" class="btn-ghost btn-sm mt-3" @click="resetFilters()">Reset semua filter</button>

            {{-- Kontrol pilih semua (mengikuti filter aktif) --}}
            <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" x-model="selectAllVisible" @change="toggleAllVisible()"
                           class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    Pilih semua yang tampil
                </label>
                <div class="flex items-center gap-2">
                    <button type="button" class="btn-secondary btn-sm" @click="selectByFilter()">Pilih hasil filter</button>
                    <button type="button" class="btn-ghost btn-sm" @click="deselectByFilter()">Batal pilih hasil filter</button>
                </div>
                <span class="text-xs text-slate-500 sm:ml-auto">
                    <span x-text="visibleIds().length">0</span> soal cocok dengan filter
                </span>
            </div>

            <div class="mt-5 space-y-6">
                @foreach($questions as $categoryName => $items)
                    <div x-show="categories.length === 0 || categories.includes({{ Illuminate\Support\Js::from($categoryName) }})">
                        <div class="mb-3 flex items-center justify-between">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $categoryName }}</p>
                            <span class="badge-slate">{{ $items->count() }} soal</span>
                        </div>
                        <div class="space-y-2">
                            @foreach($items as $question)
                                @php
                                    $usedIn = $question->used_in_sets ?? [];
                                    $hasOther = ! empty($usedIn);
                                @endphp
                                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-3 transition hover:bg-slate-50"
                                       x-show="isVisible({{ $question->id }})">
                                    <input type="checkbox" name="question_ids[]" value="{{ $question->id }}"
                                           x-model.number="selected"
                                           class="mt-0.5 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm text-slate-700">{{ \Illuminate\Support\Str::limit($question->question_text, 140) }}</span>
                                        <span class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                            @if($question->subcategory)
                                                <span class="badge-slate">{{ $question->subcategory->name }}</span>
                                            @endif
                                            <span class="badge-{{ $question->isWeighted() ? 'amber' : 'slate' }}">
                                                {{ $question->isWeighted() ? 'Berbobot' : 'Pilihan ganda' }}
                                            </span>
                                            @if($hasOther)
                                                <span class="badge-navy" title="{{ implode(', ', $usedIn) }}">
                                                    <x-icon name="information" class="h-3 w-3" /> Sudah di: {{ implode(', ', $usedIn) }}
                                                </span>
                                            @else
                                                <span class="badge-green">Belum dipakai</span>
                                            @endif
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="card p-6">
        <h2 class="font-semibold text-navy-900">Ringkasan Komposisi</h2>
        <p class="mt-1 text-sm text-slate-500">Distribusi soal terpilih per kategori utama.</p>
        <div class="mt-4 flex flex-wrap gap-2">
            @foreach($questions as $categoryName => $items)
                @php($count = $items->whereIn('id', $selected)->count())
                <span class="badge-{{ $count > 0 ? 'brand' : 'slate' }}">{{ $categoryName }}: {{ $count }}</span>
            @endforeach
            <span class="badge-navy">Total: {{ count($selected) }}</span>
        </div>
    </div>

    <div class="flex justify-end gap-3">
        <a href="{{ route('admin.exam-sets.index') }}" class="btn-secondary">Batal</a>
        <button type="submit" class="btn-brand">Simpan Paket Soal</button>
    </div>
</form>
