<x-layouts.base :title="'Mengerjakan Tes'">
    <div x-data="testRunner({
            remaining: {{ $remainingSeconds }},
            testId: {{ $test->id }},
            total: {{ $testQuestions->count() }},
            answered: {{ $answers->filter()->count() }},
            finishUrl: '{{ route('user.tests.finish', $test) }}',
         })" x-init="init()" class="min-h-screen bg-slate-50">

        {{-- Header tes --}}
        <header class="sticky top-0 z-30 text-white shadow-md" style="background: linear-gradient(135deg, #36506C 0%, #2a5298 100%);">
            <div class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <div class="flex items-center gap-3">
                    @php
                        $logoPath = setting('site_logo');
                    @endphp
                    @if($logoPath)
                        <img src="{{ asset('storage/' . $logoPath) }}" alt="{{ setting('site_name') }}" class="h-10 w-auto rounded-lg bg-white/10 p-1">
                    @else
                        <x-brand-logo variant="light" :showText="false" />
                        <span class="text-sm font-bold">{{ setting('site_name', config('catlab.name')) }}</span>
                    @endif
                </div>

                <div class="flex items-center gap-4">
                    <div class="text-right">
                        <p class="text-xs text-white/70">Soal Terjawab</p>
                        <p class="text-sm font-semibold">
                            <span x-text="answeredCount">0</span> / {{ $testQuestions->count() }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2 rounded-lg px-3 py-2"
                         :class="remaining <= 300 ? 'bg-red-500 text-white' : 'bg-white/15 text-white'">
                        <x-icon name="clock" class="h-4 w-4" />
                        <span class="font-mono text-sm font-semibold tabular-nums" x-text="formattedTime">--:--</span>
                    </div>
                    <button type="button" @click="$dispatch('open-finish')"
                            class="rounded-lg px-4 py-2 text-sm font-bold text-white shadow-sm transition-all hover:-translate-y-0.5"
                            style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                        Selesai
                    </button>
                </div>
            </div>
        </header>

        <div class="mx-auto max-w-5xl px-4 py-6 sm:px-6">
            <div class="grid gap-6 lg:grid-cols-[1fr_260px]">
                {{-- Panel soal --}}
                <div>
                    @foreach($testQuestions as $index => $testQuestion)
                        @php
                            $question = $testQuestion->question;
                            $savedOption = $answers[$testQuestion->id] ?? null;
                        @endphp
                        <div x-show="current === {{ $index }}" x-cloak class="card p-6">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                                    Soal {{ $index + 1 }} dari {{ $testQuestions->count() }}
                                </span>
                                <span class="badge-navy">{{ $question->category?->name }}</span>
                            </div>

                            <p class="mt-4 whitespace-pre-line text-base leading-relaxed text-slate-800">{{ $question->question_text }}</p>

                            @if($question->isWeighted())
                                <p class="mt-3 text-xs text-slate-400">Soal ini menggunakan penilaian berbobot.</p>
                            @endif

                            <div class="mt-5 space-y-2.5">
                                @foreach($question->options as $option)
                                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border px-4 py-3 transition-colors"
                                           :class="answers[{{ $testQuestion->id }}] === {{ $option->id }}
                                                ? 'border-[#2a5298] bg-blue-50'
                                                : 'border-slate-200 hover:bg-slate-50'">
                                        <input type="radio"
                                               name="q_{{ $testQuestion->id }}"
                                               value="{{ $option->id }}"
                                               class="mt-0.5 border-slate-300 text-[#1e3c72] focus:ring-[#2a5298]"
                                               @change="select({{ $testQuestion->id }}, {{ $option->id }})"
                                               {{ $savedOption == $option->id ? 'checked' : '' }}>
                                        <span class="flex-1">
                                            <span class="font-semibold text-slate-900">{{ $option->label }}.</span>
                                            <span class="ml-1 text-slate-700">{{ $option->option_text }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-5">
                                <div></div> {{-- Spacer agar tombol tetap di kanan --}}

                                <button type="button" class="btn-ghost btn-sm" @click="clear({{ $testQuestion->id }})">
                                    Hapus Jawaban
                                </button>

                                <template x-if="current < total - 1">
                                    <button type="button" class="rounded-lg px-5 py-2.5 text-sm font-bold text-white shadow-sm transition-all hover:-translate-y-0.5"
                                            style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);" @click="next()">
                                        Berikutnya <x-icon name="arrow-right" class="h-4 w-4 inline" />
                                    </button>
                                </template>
                                <template x-if="current === total - 1">
                                    <button type="button" class="rounded-lg px-5 py-2.5 text-sm font-bold text-white shadow-sm"
                                            style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);" @click="$dispatch('open-finish')">
                                        Selesai
                                    </button>
                                </template>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Navigasi nomor --}}
                <aside class="lg:sticky lg:top-24 lg:self-start">
                    <div class="card p-5">
                        <h3 class="text-sm font-semibold text-slate-900">Navigasi Soal</h3>

                        <div class="mt-4 grid grid-cols-6 gap-2 lg:grid-cols-5">
                            @foreach($testQuestions as $index => $testQuestion)
                                <button type="button"
                                        @click="current = {{ $index }}"
                                        class="flex h-9 w-9 items-center justify-center rounded-md text-xs font-semibold transition-colors"
                                        :class="navClass({{ $testQuestion->id }}, {{ $index }})">
                                    {{ $index + 1 }}
                                </button>
                            @endforeach
                        </div>

                        <div class="mt-5 space-y-2 border-t border-slate-100 pt-4 text-xs text-slate-500">
                            <div class="flex items-center gap-2">
                                <span class="h-3 w-3 rounded" style="background:#1e3c72;"></span> Sudah dijawab
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="h-3 w-3 rounded bg-amber-400"></span> Sedang dikerjakan
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="h-3 w-3 rounded border border-slate-300 bg-white"></span> Belum dijawab
                            </div>
                        </div>

                        <button type="button" @click="$dispatch('open-finish')"
                                class="mt-5 w-full rounded-lg px-4 py-2.5 text-sm font-bold text-white shadow-sm transition-all hover:-translate-y-0.5"
                                style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                            Selesaikan Tes
                        </button>
                    </div>
                </aside>
            </div>
        </div>

        {{-- Modal konfirmasi selesai --}}
        <div x-data="{ open: false }" @open-finish.window="open = true" x-show="open" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-navy-950/50" @click="open = false"></div>
            <div class="relative w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-dropdown">
                <h3 class="text-lg font-bold text-navy-900">Selesaikan tes?</h3>
                <p class="mt-2 text-sm text-slate-500">
                    Anda telah menjawab <span class="font-semibold text-navy-900" x-text="answeredCount"></span>
                    dari {{ $testQuestions->count() }} soal. Jawaban yang belum diisi akan dihitung salah.
                </p>

                <template x-if="unansweredCount > 0">
                    <div class="mt-4">
                        <x-alert type="warning">
                            Masih ada <span class="font-semibold" x-text="unansweredCount"></span> soal yang belum dijawab.
                        </x-alert>
                    </div>
                </template>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" class="btn-secondary" @click="open = false">Kembali</button>
                    <form method="POST" :action="finishUrl">
                        @csrf
                        <button type="submit" class="btn-brand">Ya, Selesaikan</button>
                    </form>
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
                    if (this.current === index) return 'ring-2 ring-[#2a5298] ring-offset-1 bg-blue-50 text-[#1e3c72]';
                    const answered = this.answers[questionId];
                    return answered
                        ? 'bg-catbn text-white'
                        : 'border border-slate-300 bg-white text-slate-500 hover:bg-slate-100';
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
