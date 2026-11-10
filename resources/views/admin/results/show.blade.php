<x-layouts.admin title="Detail Hasil Tes" active="results">
    <div class="space-y-6">
        <x-page-header :title="'Hasil Tes — ' . ($test->user?->name ?? 'User')" :subtitle="$test->finished_at?->translatedFormat('d F Y, H:i')">
            <x-slot:actions>
                <a href="{{ route('admin.results.index') }}" class="btn-secondary btn-sm">Kembali</a>
            </x-slot:actions>
        </x-page-header>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl bg-navy-950 p-6 text-white">
                <p class="text-sm text-navy-200">Total Nilai</p>
                <p class="mt-2 text-3xl font-extrabold">{{ number_format((float) $test->score, 0) }}</p>
            </div>
            <x-stat-card label="Benar" :value="$test->correct_count" icon="check" tone="green" />
            <x-stat-card label="Salah" :value="$test->wrong_count" icon="x-mark" tone="red" />
            <x-stat-card label="Tidak Dijawab" :value="$test->unanswered_count" icon="exclamation" tone="amber" />
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card label="Nilai TWK" :value="number_format((float) $test->score_twk, 0)" icon="shield" tone="navy" />
            <x-stat-card label="Nilai TIU" :value="number_format((float) $test->score_tiu, 0)" icon="chart" tone="brand" />
            <x-stat-card label="Nilai TKP" :value="number_format((float) $test->score_tkp, 0)" icon="users" tone="green" />
        </div>

        <div class="card">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="font-semibold text-navy-900">Daftar Jawaban</h2>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Soal</th>
                            <th>Jawaban User</th>
                            <th>Status</th>
                            <th>Poin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($testQuestions as $index => $tq)
                            @php($answer = $answers[$tq->id] ?? null)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td class="max-w-lg">
                                    <div class="flex items-start gap-2">
                                        @if($tq->question->image_path)
                                            <img src="{{ asset('storage/'.$tq->question->image_path) }}" alt="Gambar soal"
                                                 class="h-10 w-10 shrink-0 rounded border border-slate-200 object-cover">
                                        @endif
                                        <p class="line-clamp-2 text-slate-700">{{ $tq->question->question_text }}</p>
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-400">{{ $tq->question->category?->name }}</p>
                                </td>
                                <td class="font-semibold text-navy-900">{{ $answer?->selected_label ?? '—' }}</td>
                                <td>
                                    @if(! $answer || ! $answer->question_option_id)
                                        <span class="badge-amber">Kosong</span>
                                    @elseif($answer->is_correct)
                                        <span class="badge-green">Benar</span>
                                    @else
                                        <span class="badge-red">Salah</span>
                                    @endif
                                </td>
                                <td class="font-medium text-navy-900">{{ number_format((float) ($answer->score ?? 0), 0) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.admin>
