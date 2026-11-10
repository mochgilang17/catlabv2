<x-layouts.user title="Hasil Tes" active="history">
    <div class="space-y-6">
        {{-- Header --}}
        <div class="card overflow-hidden">
            <div class="border-b border-slate-200 bg-slate-50 px-6 py-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-xl font-bold text-navy-900">Hasil Tes</h1>
                        <p class="mt-1 text-sm text-slate-500">
                            Dikerjakan {{ $test->finished_at?->translatedFormat('d F Y, H:i') }}
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <a href="#pembahasan" class="btn-secondary btn-sm">Lihat Pembahasan</a>
                        <a href="{{ route('user.dashboard') }}" class="btn-brand btn-sm">Kembali ke Dashboard</a>
                    </div>
                </div>
            </div>

            {{-- Nilai total --}}
            <div class="grid gap-6 p-6 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl bg-navy-950 p-6 text-white">
                    <p class="text-sm text-navy-200">Total Nilai</p>
                    <p class="mt-2 text-4xl font-extrabold tracking-tight">{{ number_format($summary['score'], 0) }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 p-6">
                    <p class="text-sm text-slate-500">Jumlah Soal</p>
                    <p class="mt-2 text-3xl font-bold text-navy-900">{{ $summary['total'] }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 p-6">
                    <p class="text-sm text-slate-500">Benar</p>
                    <p class="mt-2 text-3xl font-bold text-emerald-600">{{ $summary['correct'] }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 p-6">
                    <p class="text-sm text-slate-500">Salah / Kosong</p>
                    <p class="mt-2 text-3xl font-bold text-red-600">{{ $summary['wrong'] }}<span class="text-lg text-slate-400"> / {{ $summary['unanswered'] }}</span></p>
                </div>
            </div>
        </div>

        {{-- Skor per subtes --}}
        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card label="Nilai TWK" :value="number_format($summary['score_twk'], 0)" icon="shield" tone="navy" />
            <x-stat-card label="Nilai TIU" :value="number_format($summary['score_tiu'], 0)" icon="chart" tone="brand" />
            <x-stat-card label="Nilai TKP" :value="number_format($summary['score_tkp'], 0)" icon="users" tone="green" />
        </div>

        <div class="card flex flex-wrap items-center justify-between gap-4 p-5">
            <div class="flex items-center gap-3">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                    <x-icon name="clock" class="h-5 w-5" />
                </span>
                <div>
                    <p class="text-sm font-semibold text-navy-900">Waktu Pengerjaan</p>
                    <p class="text-sm text-slate-500">{{ $summary['duration'] }} dari {{ $test->duration_minutes }} menit tersedia</p>
                </div>
            </div>
            <x-status-badge :status="$test->status" />
        </div>

        {{-- Daftar soal & pembahasan --}}
        <div id="pembahasan" class="space-y-4">
            <h2 class="text-lg font-bold text-navy-900">Daftar Soal & Pembahasan</h2>

            @foreach($testQuestions as $index => $testQuestion)
                @php
                    $question = $testQuestion->question;
                    $answer = $answers[$testQuestion->id] ?? null;
                    $selectedId = $answer?->question_option_id;
                @endphp

                <div class="card p-6">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span class="flex h-7 w-7 items-center justify-center rounded-md bg-slate-100 text-xs font-semibold text-slate-600">{{ $index + 1 }}</span>
                            <span class="badge-navy">{{ $question->category?->name }}</span>
                            @if($question->subcategory)
                                <span class="badge-slate">{{ $question->subcategory->name }}</span>
                            @endif
                        </div>
                        @if($question->isWeighted())
                            <span class="badge-brand">Berbobot</span>
                        @elseif($answer && $answer->is_correct)
                            <span class="badge-green">Benar</span>
                        @elseif($answer && $answer->question_option_id)
                            <span class="badge-red">Salah</span>
                        @else
                            <span class="badge-amber">Tidak dijawab</span>
                        @endif
                    </div>

                    <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $question->question_text }}</p>

                    @if($question->image_path)
                        <img src="{{ asset('storage/'.$question->image_path) }}" alt="Gambar soal"
                             class="mt-3 max-h-72 w-auto rounded-lg border border-slate-200" loading="lazy">
                    @endif

                    <div class="mt-4 space-y-2">
                        @foreach($question->options as $option)
                            @php
                                $isSelected = $selectedId == $option->id;
                                $isCorrect = $question->isWeighted() ? ($option->weight === 5) : $option->is_correct;
                                $border = $isSelected && !$isCorrect ? 'border-red-300 bg-red-50'
                                    : ($isCorrect ? 'border-emerald-300 bg-emerald-50' : 'border-slate-200');
                            @endphp
                            <div class="flex items-start gap-3 rounded-lg border px-4 py-2.5 {{ $border }}">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-xs font-semibold
                                    {{ $isCorrect ? 'bg-emerald-500 text-white' : ($isSelected ? 'bg-red-500 text-white' : 'bg-slate-100 text-slate-500') }}">
                                    {{ $option->label }}
                                </span>
                                <span class="flex-1 text-sm text-slate-700">{{ $option->option_text }}
                                    @if($option->image_path)
                                        <img src="{{ asset('storage/'.$option->image_path) }}" alt="Gambar opsi {{ $option->label }}"
                                             class="mt-2 max-h-40 w-auto rounded border border-slate-200" loading="lazy">
                                    @endif
                                </span>
                                <span class="flex shrink-0 items-center gap-2">
                                    @if($question->isWeighted())
                                        <span class="text-xs font-medium text-slate-400">Bobot {{ $option->weight }}</span>
                                    @endif
                                    @if($isSelected)
                                        <span class="text-xs font-semibold {{ $isCorrect ? 'text-emerald-600' : 'text-red-600' }}">Jawaban Anda</span>
                                    @endif
                                    @if($isCorrect)
                                        <span class="text-xs font-semibold text-emerald-600">Kunci</span>
                                    @endif
                                </span>
                            </div>
                        @endforeach
                    </div>

                    @if($question->explanation)
                        <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pembahasan</p>
                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $question->explanation }}</p>
                        </div>
                    @endif

                    <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-400">
                        <span>Poin diperoleh: <span class="font-semibold text-navy-800">{{ number_format((float) ($answer->score ?? 0), 0) }}</span></span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="flex justify-center gap-3 py-4">
            <a href="{{ route('user.tests.index') }}" class="btn-secondary">Riwayat Tes</a>
            <a href="{{ route('user.dashboard') }}" class="btn-brand">Kembali ke Dashboard</a>
        </div>
    </div>
</x-layouts.user>
