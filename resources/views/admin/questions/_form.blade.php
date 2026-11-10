@props(['question' => null, 'categories' => collect(), 'action', 'method' => 'POST'])

@php
    $defaultScoring = old('scoring_type', $question->scoring_type ?? 'correct');
    $defaultCategory = old('category_id', $question->category_id ?? '');
    $defaultSub = old('subcategory_id', $question->subcategory_id ?? '');

    // Susun data opsi untuk Alpine
    $initialOptions = [];
    if ($question && $question->options->isNotEmpty()) {
        foreach ($question->options as $opt) {
            $initialOptions[] = [
                'label' => $opt->label,
                'text' => $opt->option_text,
                'image' => $opt->image_path ? asset('storage/'.$opt->image_path) : null,
                'is_correct' => (bool) $opt->is_correct,
                'weight' => (int) $opt->weight,
            ];
        }
    } else {
        foreach (['A', 'B', 'C', 'D', 'E'] as $label) {
            $initialOptions[] = ['label' => $label, 'text' => '', 'image' => null, 'is_correct' => false, 'weight' => 0];
        }
    }
    $initialOptions = old('options') ? collect(old('options'))->map(fn ($o) => [
        'label' => $o['label'] ?? '',
        'text' => $o['option_text'] ?? ($o['text'] ?? ''),
        'image' => null,
        'is_correct' => ! empty($o['is_correct']),
        'weight' => (int) ($o['weight'] ?? 0),
    ])->all() : $initialOptions;
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6" enctype="multipart/form-data"
      x-data="questionForm(@js($initialOptions), '{{ $defaultScoring }}')">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Kolom kiri: pertanyaan & opsi --}}
        <div class="space-y-6 lg:col-span-2">
            <div class="card p-6 space-y-5">
                <div>
                    <label for="question_text" class="form-label">Pertanyaan <span class="text-red-500">*</span></label>
                    <textarea id="question_text" name="question_text" rows="4" class="form-textarea" required
                              placeholder="Tulis pertanyaan di sini...">{{ old('question_text', $question->question_text ?? '') }}</textarea>
                    @error('question_text') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="image" class="form-label">Gambar Soal <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="image" type="file" name="image" accept="image/png,image/jpeg,image/webp"
                           class="block w-full text-sm text-slate-500 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                    <p class="mt-1 text-xs text-slate-400">JPG, PNG, atau WEBP. Maks 5 MB.</p>
                    @error('image') <p class="form-error">{{ $message }}</p> @enderror
                    @if($question?->image_path)
                        <img src="{{ asset('storage/'.$question->image_path) }}" alt="Gambar soal saat ini"
                             class="mt-3 max-h-40 w-auto rounded-lg border border-slate-200">
                    @endif
                </div>

                <div>
                    <label for="explanation" class="form-label">Pembahasan</label>
                    <textarea id="explanation" name="explanation" rows="4" class="form-textarea"
                              placeholder="Penjelasan jawaban (opsional)">{{ old('explanation', $question->explanation ?? '') }}</textarea>
                    @error('explanation') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Opsi jawaban --}}
            <div class="card p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="font-semibold text-navy-900">Pilihan Jawaban</h2>
                        <p class="mt-1 text-xs text-slate-500" x-text="hintText"></p>
                    </div>
                    <button type="button" class="btn-secondary btn-sm" @click="addOption()" x-show="options.length < 6">
                        <x-icon name="plus" class="h-4 w-4" /> Tambah Opsi
                    </button>
                </div>

                @error('correct_label') <p class="form-error mt-2">{{ $message }}</p> @enderror

                <div class="mt-4 space-y-3">
                    <template x-for="(option, index) in options" :key="index">
                        <div class="flex items-start gap-3 rounded-lg border border-slate-200 p-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-slate-100 text-sm font-bold text-slate-600"
                                  x-text="option.label"></span>

                            <div class="flex-1 space-y-2">
                                <textarea x-model="option.text" rows="2" class="form-textarea w-full text-sm"
                                          :name="`options[${index}][option_text]`"
                                          placeholder="Teks pilihan jawaban..."></textarea>

                                <div class="flex items-center gap-3">
                                    <input type="file" :name="`options[${index}][image]`"
                                           accept="image/png,image/jpeg,image/webp"
                                           class="block w-full text-xs text-slate-500 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                                    <template x-if="option.image">
                                        <img :src="option.image" alt="Gambar opsi"
                                             class="h-12 w-12 shrink-0 rounded border border-slate-200 object-cover">
                                    </template>
                                </div>
                            </div>

                            <input type="hidden" :name="`options[${index}][label]`" :value="option.label">

                            {{-- Mode PG: radio jawaban benar --}}
                            <template x-if="scoring === 'correct'">
                                <label class="flex shrink-0 cursor-pointer flex-col items-center gap-1 pt-1">
                                    <input type="radio" name="correct_radio" value=""
                                           :checked="option.is_correct"
                                           @change="setCorrect(index)"
                                           class="border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                    <span class="text-[10px] font-medium text-slate-400">Benar</span>
                                </label>
                            </template>

                            {{-- Mode berbobot: bobot 1-5 --}}
                            <template x-if="scoring === 'weighted'">
                                <div class="flex shrink-0 flex-col items-center gap-1 pt-1">
                                    <input type="number" min="0" max="5" x-model.number="option.weight"
                                           :name="`options[${index}][weight]`"
                                           class="w-16 rounded-md border-slate-300 text-center text-sm focus:border-brand-500 focus:ring-brand-500">
                                    <span class="text-[10px] font-medium text-slate-400">Bobot</span>
                                </div>
                            </template>

                            <button type="button" class="shrink-0 p-1.5 text-slate-400 hover:text-red-500"
                                    @click="removeOption(index)" x-show="options.length > 2">
                                <x-icon name="trash" class="h-4 w-4" />
                            </button>
                        </div>
                    </template>
                </div>

                {{-- Hidden marker untuk is_correct (PG) --}}
                <template x-for="(option, index) in options" :key="'hidden-' + index">
                    <input type="hidden" :name="`options[${index}][is_correct]`" :value="option.is_correct ? 1 : 0">
                </template>
            </div>
        </div>

        {{-- Kolom kanan: pengaturan --}}
        <div class="space-y-6">
            <div class="card p-6 space-y-5">
                <div>
                    <label for="category_id" class="form-label">Kategori Utama <span class="text-red-500">*</span></label>
                    <select id="category_id" name="category_id" class="form-select" required
                            x-model="categoryId" @change="subcategoryId = ''">
                        <option value="">Pilih kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="subcategory_id" class="form-label">Subkategori</label>
                    <select id="subcategory_id" name="subcategory_id" class="form-select" x-model="subcategoryId">
                        <option value="">— Tidak ada —</option>
                        <template x-for="sub in availableSubcategories" :key="sub.id">
                            <option :value="sub.id" x-text="sub.name" :selected="subcategoryId == sub.id"></option>
                        </template>
                    </select>
                    @error('subcategory_id') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="scoring_type" class="form-label">Skema Penilaian <span class="text-red-500">*</span></label>
                    <select id="scoring_type" name="scoring_type" class="form-select" x-model="scoring">
                        <option value="correct">Pilihan Ganda (satu benar)</option>
                        <option value="weighted">Berbobot (nilai per opsi)</option>
                    </select>
                </div>

                <label class="flex items-center gap-3">
                    <input type="checkbox" name="is_active" value="1"
                           class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                           {{ old('is_active', $question->is_active ?? true) ? 'checked' : '' }}>
                    <span class="text-sm font-medium text-slate-700">Aktifkan soal</span>
                </label>
            </div>

            <div class="flex flex-col gap-3">
                <button type="submit" class="btn-brand w-full">{{ $question ? 'Simpan Perubahan' : 'Simpan Soal' }}</button>
                <a href="{{ route('admin.questions.index') }}" class="btn-secondary w-full">Batal</a>
            </div>
        </div>
    </div>
</form>

@php
    $subMap = $categories->mapWithKeys(fn ($c) => [$c->id => $c->children->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values()]);
@endphp

@push('scripts')
<script>
    function questionForm(initialOptions, scoring) {
        return {
            options: initialOptions,
            scoring: scoring,
            categoryId: '{{ $defaultCategory }}',
            subcategoryId: '{{ $defaultSub }}',
            subcategories: @json($subMap),

            get availableSubcategories() {
                return this.subcategories[this.categoryId] || [];
            },

            get hintText() {
                return this.scoring === 'weighted'
                    ? 'Isi bobot (0–5) untuk setiap pilihan. Soal berbobot seperti TKP.'
                    : 'Pilih satu jawaban benar dengan menandai tombol "Benar".';
            },

            setCorrect(index) {
                this.options.forEach((o, i) => o.is_correct = (i === index));
            },

            addOption() {
                const labels = ['A', 'B', 'C', 'D', 'E', 'F'];
                const label = labels[this.options.length] || 'X';
                this.options.push({ label: label, text: '', image: null, is_correct: false, weight: 0 });
            },

            removeOption(index) {
                this.options.splice(index, 1);
                // Relabel ulang A, B, C...
                const labels = ['A', 'B', 'C', 'D', 'E', 'F'];
                this.options.forEach((o, i) => o.label = labels[i]);
            },
        };
    }
</script>
@endpush
