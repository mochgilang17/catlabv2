@props(['examSet' => null, 'questions' => collect(), 'action', 'method' => 'POST'])

@php
    $selected = collect(old('question_ids', $examSet && $examSet->relationLoaded('examSetQuestions') ? $examSet->examSetQuestions->pluck('question_id')->all() : []))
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

    <div class="card p-6" x-data="{ filter: '' }">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="font-semibold text-navy-900">Pilih Soal</h2>
                <p class="mt-1 text-sm text-slate-500">Centang soal yang menjadi anggota paket. Urutan mengikuti centang pertama.</p>
            </div>
            <span class="badge-brand">{{ count($selected) }} dipilih dari {{ $totalQuestions }} soal</span>
        </div>

        @if($totalQuestions === 0)
            <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                Belum ada soal aktif. Tambahkan soal terlebih dahulu di menu Soal.
            </div>
        @else
            <div class="mt-4">
                <input type="search" x-model="filter" class="form-input" placeholder="Cari soal...">
            </div>

            <div class="mt-5 space-y-6">
                @foreach($questions as $categoryName => $items)
                    <div x-show="filter === '' || {{ Illuminate\Support\Js::from($items->pluck('question_text')->map(fn ($t) => mb_substr($t, 0, 120))->all()) }}.some(t => t.toLowerCase().includes(filter.toLowerCase()))">
                        <p class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-400">{{ $categoryName }}</p>
                        <div class="space-y-2">
                            @foreach($items as $question)
                                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-3 transition hover:bg-slate-50"
                                       x-show="filter === '' || {{ Illuminate\Support\Js::from(mb_substr($question->question_text, 0, 120)) }}.toLowerCase().includes(filter.toLowerCase())">
                                    <input type="checkbox" name="question_ids[]" value="{{ $question->id }}"
                                           class="mt-0.5 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                                           @checked(in_array($question->id, $selected, true))>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm text-slate-700">{{ \Illuminate\Support\Str::limit($question->question_text, 140) }}</span>
                                        <span class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-400">
                                            @if($question->subcategory)
                                                <span class="badge-slate">{{ $question->subcategory->name }}</span>
                                            @endif
                                            <span class="badge-{{ $question->isWeighted() ? 'amber' : 'slate' }}">
                                                {{ $question->isWeighted() ? 'Berbobot' : 'Pilihan ganda' }}
                                            </span>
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

    <div class="flex justify-end gap-3">
        <a href="{{ route('admin.exam-sets.index') }}" class="btn-secondary">Batal</a>
        <button type="submit" class="btn-brand">Simpan Paket Soal</button>
    </div>
</form>
