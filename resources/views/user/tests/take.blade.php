<x-layouts.base :title="'Mengerjakan Tes'">
    <div x-data="testRunner({
            remaining: {{ $remainingSeconds }},
            testId: {{ $test->id }},
            total: {{ $testQuestions->count() }},
            answered: {{ $answers->filter()->count() }},
            finishUrl: '{{ route('user.tests.finish', $test) }}',
         })" x-init="init()" class="flex min-h-screen flex-col bg-[#dfe6f0]">

        {{-- ===== TOP BAR (ala CAT BKN) ===== --}}
        <div class="bkn-topbar text-white">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-2.5 sm:px-6">
                <div class="flex items-center gap-3">
                    <div class="leading-tight">
                        <p class="text-sm font-bold uppercase tracking-wide">Computer Assisted Test</p>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <div class="hidden text-right leading-tight sm:block">
                        <p class="text-[10px] uppercase tracking-wider text-white/70">Sesi</p>
                        <p class="text-xs font-semibold">Seleksi Kompetensi Dasar</p>
                    </div>
                    <div class="flex items-center gap-2.5 rounded-md border border-white/30 bg-white/10 px-3.5 py-2">
                        <x-icon name="clock" class="h-5 w-5 shrink-0" />
                        <div class="leading-tight">
                            <p class="text-[10px] uppercase tracking-wider text-white/75">Sisa Waktu</p>
                            <span class="font-mono text-lg font-bold leading-none tabular-nums" x-text="formattedTime">--:--</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== SUB BAR: identitas peserta + info soal ===== --}}
        <div class="bkn-subbar border-b border-[#c9d6ea]">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 py-2 text-slate-700 sm:px-6">
                <div class="flex flex-wrap items-center gap-x-6 gap-y-1">
                    <div class="flex items-center gap-2 text-xs">
                        <span class="text-slate-500">Nama Peserta</span>
                        <span class="font-bold uppercase text-[#14418a]">{{ auth()->user()?->name ?? 'PESERTA' }}</span>
                    </div>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="text-slate-500">No. Peserta</span>
                        <span class="font-mono font-semibold">{{ str_pad((string) (auth()->id() ?? 0), 6, '0', STR_PAD_LEFT) }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-4 text-xs">
                    <span class="text-slate-500">Terjawab</span>
                    <span class="font-bold text-[#14418a]">
                        <span x-text="answeredCount">0</span> / {{ $testQuestions->count() }}
                    </span>
                    <div class="flex items-center gap-1.5 rounded border border-white/40 bg-transparent px-2 py-1 sm:hidden">
                        <x-icon name="clock" class="h-3.5 w-3.5" />
                        <span class="font-mono font-bold tabular-nums" x-text="formattedTime">--:--</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== KONTEN ===== --}}
        <div class="mx-auto w-full max-w-6xl flex-1 px-4 py-4 sm:px-6">
            <div class="grid gap-4 lg:grid-cols-[300px_1fr]">

                {{-- ===== KIRI: Daftar Hadir Soal (navigasi) ===== --}}
                <aside class="lg:order-1">
                    <div class="lg:sticky lg:top-4">
                        <div class="bkn-panel overflow-hidden">
                            <div class="bkn-panel-head flex items-center justify-between px-3 py-2">
                                <span class="text-xs font-bold uppercase tracking-wide">Daftar Soal</span>
                                <span class="rounded bg-[#1e5bb8] px-2 py-0.5 text-[10px] font-bold text-white">
                                    {{ $testQuestions->count() }} Soal
                                </span>
                            </div>

                            <div class="p-3">
                                <div class="grid grid-cols-6 gap-1.5 sm:grid-cols-8 lg:grid-cols-5">
                                    @foreach($testQuestions as $index => $testQuestion)
                                        <button type="button"
                                                @click="current = {{ $index }}"
                                                class="bkn-nav-btn"
                                                :class="navClass({{ $testQuestion->id }}, {{ $index }})">
                                            {{ $index + 1 }}
                                        </button>
                                    @endforeach
                                </div>

                                {{-- Legenda --}}
                                <div class="mt-4 space-y-2 border-t border-[#dbe4f1] pt-3 text-[11px] text-slate-600">
                                    <div class="flex items-center gap-2">
                                        <span class="bkn-legend-swatch bkn-nav-current"></span>
                                        <span>Soal aktif / sedang dikerjakan</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="bkn-legend-swatch bkn-nav-answered"></span>
                                        <span>Sudah dijawab</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="bkn-legend-swatch border border-[#c2cfe4] bg-white"></span>
                                        <span>Belum dijawab</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <button type="button" @click="$dispatch('open-finish')"
                                class="mt-3 w-full rounded bg-[#1e5bb8] px-4 py-2.5 text-sm font-bold text-white shadow-sm transition-colors hover:bg-[#17478f]">
                            Akhiri Ujian
                        </button>
                    </div>
                </aside>

                {{-- ===== KANAN: Panel Soal ===== --}}
                <main class="lg:order-2">
                    @foreach($testQuestions as $index => $testQuestion)
                        @php
                            $question = $testQuestion->question;
                            $savedOption = $answers[$testQuestion->id] ?? null;
                        @endphp
                        <div x-show="current === {{ $index }}" x-cloak class="bkn-panel overflow-hidden">
                            {{-- Head soal --}}
                            <div class="bkn-panel-head flex items-center justify-between px-4 py-2.5">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-7 min-w-7 items-center justify-center rounded bg-[#1e5bb8] px-2 text-sm font-bold text-white">
                                        {{ $index + 1 }}
                                    </span>
                                    <span class="text-xs font-semibold uppercase tracking-wide">
                                        {{ $question->category?->name ?? 'Soal' }}
                                    </span>
                                </div>
                                <span class="text-xs font-medium text-slate-500">
                                    Soal {{ $index + 1 }} dari {{ $testQuestions->count() }}
                                </span>
                            </div>

                            <div class="p-4 sm:p-6">
                                <p class="whitespace-pre-line text-[15px] leading-relaxed text-slate-800">{{ $question->question_text }}</p>

                                @if($question->image_path)
                                    <img src="{{ asset('storage/'.$question->image_path) }}" alt="Gambar soal"
                                         class="mt-4 max-h-80 w-auto rounded-lg border border-slate-200" loading="lazy">
                                @endif

                                @if($question->isWeighted())
                                    <p class="mt-3 text-xs italic text-slate-400">Soal ini menggunakan penilaian berbobot.</p>
                                @endif

                                <div class="mt-5 space-y-2.5">
                                    @foreach($question->options as $option)
                                        <label class="bkn-option"
                                               :class="answers[{{ $testQuestion->id }}] === {{ $option->id }} ? 'bkn-option-selected' : ''">
                                            <input type="radio"
                                                   name="q_{{ $testQuestion->id }}"
                                                   value="{{ $option->id }}"
                                                   class="mt-1 border-slate-300 text-[#1e5bb8] focus:ring-[#1e5bb8]"
                                                   @change="select({{ $testQuestion->id }}, {{ $option->id }})"
                                                   {{ $savedOption == $option->id ? 'checked' : '' }}>
                                            <span class="flex-1 text-[15px] leading-relaxed">
                                                <span class="font-bold text-slate-900">{{ $option->label }}.</span>
                                                <span class="ml-1 text-slate-700">{{ $option->option_text }}</span>
                                                @if($option->image_path)
                                                    <img src="{{ asset('storage/'.$option->image_path) }}" alt="Gambar opsi {{ $option->label }}"
                                                         class="mt-2 max-h-48 w-auto rounded border border-slate-200" loading="lazy">
                                                @endif
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Footer navigasi soal --}}
                            <div class="bkn-footer-nav flex items-center justify-between gap-2 px-4 py-3">
                                <button type="button" @click="prev()" :disabled="current === 0"
                                        class="inline-flex items-center gap-1.5 rounded border border-[#1e5bb8] bg-white px-4 py-2 text-xs font-bold text-[#1e5bb8] transition-colors hover:bg-[#eef4ff] disabled:cursor-not-allowed disabled:opacity-40">
                                    <x-icon name="arrow-left" class="h-4 w-4" /> Sebelumnya
                                </button>

                                <button type="button" @click="clear({{ $testQuestion->id }})"
                                        class="text-xs font-semibold text-slate-500 underline-offset-2 hover:text-red-600 hover:underline">
                                    Hapus Jawaban
                                </button>

                                <template x-if="current < total - 1">
                                    <button type="button" @click="next()"
                                            class="inline-flex items-center gap-1.5 rounded bg-[#1e5bb8] px-4 py-2 text-xs font-bold text-white transition-colors hover:bg-[#17478f]">
                                        Selanjutnya <x-icon name="arrow-right" class="h-4 w-4" />
                                    </button>
                                </template>
                                <template x-if="current === total - 1">
                                    <button type="button" @click="$dispatch('open-finish')"
                                            class="inline-flex items-center gap-1.5 rounded bg-[#178a3e] px-4 py-2 text-xs font-bold text-white transition-colors hover:bg-[#126b30]">
                                        Akhiri Ujian
                                    </button>
                                </template>
                            </div>
                        </div>
                    @endforeach
                </main>
            </div>
        </div>

        {{-- ===== MODAL KONFIRMASI SELESAI ===== --}}
        <div x-data="{ open: false }" @open-finish.window="open = true" x-show="open" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/60" @click="open = false"></div>
            <div class="relative w-full max-w-md overflow-hidden rounded-lg border border-[#c9d6ea] bg-white shadow-xl">
                <div class="bkn-panel-head px-5 py-3">
                    <h3 class="text-sm font-bold uppercase tracking-wide">Konfirmasi Akhiri Ujian</h3>
                </div>
                <div class="p-5">
                    <p class="text-sm text-slate-600">
                        Anda telah menjawab <span class="font-bold text-[#14418a]" x-text="answeredCount"></span>
                        dari {{ $testQuestions->count() }} soal. Jawaban yang belum diisi akan dihitung salah.
                    </p>

                    <template x-if="unansweredCount > 0">
                        <div class="mt-4 rounded border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm text-amber-800">
                            <x-icon name="exclamation" class="mr-1 inline h-4 w-4" />
                            Masih ada <span class="font-bold" x-text="unansweredCount"></span> soal yang belum dijawab.
                        </div>
                    </template>

                    <div class="mt-6 flex justify-end gap-2">
                        <button type="button" @click="open = false"
                                class="rounded border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Kembali
                        </button>
                        <form method="POST" :action="finishUrl">
                            @csrf
                            <button type="submit"
                                    class="rounded bg-[#178a3e] px-4 py-2 text-sm font-bold text-white hover:bg-[#126b30]">
                                Ya, Selesaikan
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function testRunner(config) {
            return {
                current: 0,
                total: config.total,
                remaining: config.remaining,
                testId: config.testId,
                finishUrl: config.finishUrl,
                answers: @json($answers),
                answeredCount: config.answered,
                saving: false,

                init() {
                    // Cegah tombol back browser
                    history.pushState(null, null, location.href);
                    window.onpopstate = function () {
                        history.go(1);
                    };

                    // Peringatan jika reload/keluar halaman
                    window.addEventListener('beforeunload', (e) => {
                        e.preventDefault();
                        e.returnValue = '';
                    });

                    // Timer dihitung dari sisa detik yang diberikan server.
                    setInterval(() => {
                        if (this.remaining > 0) {
                            this.remaining--;
                            if (this.remaining === 0) {
                                this.autoSubmit();
                            }
                        }
                    }, 1000);
                },

                get unansweredCount() {
                    return this.total - this.answeredCount;
                },

                get formattedTime() {
                    const m = Math.floor(this.remaining / 60);
                    const s = this.remaining % 60;
                    return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
                },

                navClass(questionId, index) {
                    if (this.current === index) return 'bkn-nav-current';
                    const answered = this.answers[questionId];
                    return answered ? 'bkn-nav-answered' : '';
                },

                select(testQuestionId, optionId) {
                    this.answers[testQuestionId] = optionId;
                    this.save(testQuestionId, optionId);
                },

                clear(testQuestionId) {
                    delete this.answers[testQuestionId];
                    document.querySelectorAll(`input[name="q_${testQuestionId}"]`).forEach(el => el.checked = false);
                    this.save(testQuestionId, null);
                },

                async save(testQuestionId, optionId) {
                    try {
                        const res = await fetch(`{{ url('app/tes/' . $test->id . '/jawab') }}/${testQuestionId}`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ option_id: optionId }),
                        });
                        const data = await res.json();
                        if (data.ok) {
                            this.answeredCount = Object.values(this.answers).filter(Boolean).length;
                        }
                    } catch (e) {
                        console.error('Gagal menyimpan jawaban', e);
                    }
                },

                prev() { if (this.current > 0) this.current--; },
                next() { if (this.current < this.total - 1) this.current++; },

                autoSubmit() {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = this.finishUrl;
                    const token = document.createElement('input');
                    token.type = 'hidden';
                    token.name = '_token';
                    token.value = document.querySelector('meta[name=csrf-token]').content;
                    form.appendChild(token);
                    document.body.appendChild(form);
                    form.submit();
                },
            };
        }
    </script>
    @endpush
</x-layouts.base>
