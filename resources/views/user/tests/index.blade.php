<x-layouts.user title="Riwayat Tes" active="history">
    <div class="space-y-6">
        <x-page-header title="Riwayat Tes" subtitle="Seluruh hasil tes yang pernah Anda kerjakan.">
            <x-slot:actions>
                <a href="{{ route('user.tests.create') }}" class="btn-brand">
                    <x-icon name="play" class="h-4 w-4" /> Mulai Tes Baru
                </a>
            </x-slot:actions>
        </x-page-header>

        @if($tests->isEmpty())
            <x-empty-state icon="clipboard-list" title="Belum ada riwayat tes" description="Mulai tes pertama Anda untuk melihat riwayat dan nilai di sini.">
                <a href="{{ route('user.tests.create') }}" class="btn-brand">Mulai Tes</a>
            </x-empty-state>
        @else
            <div class="card">
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jumlah Soal</th>
                                <th>Benar</th>
                                <th>Salah</th>
                                <th>Nilai</th>
                                <th>Waktu</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tests as $test)
                                <tr>
                                    <td>{{ $test->finished_at?->translatedFormat('d M Y, H:i') }}</td>
                                    <td>{{ $test->total_questions }}</td>
                                    <td class="font-medium text-emerald-600">{{ $test->correct_count }}</td>
                                    <td class="font-medium text-red-600">{{ $test->wrong_count }}</td>
                                    <td><span class="font-semibold text-navy-900">{{ number_format((float) $test->score, 0) }}</span></td>
                                    <td class="text-slate-500">{{ $test->durationFormatted() }}</td>
                                    <td><x-status-badge :status="$test->status" /></td>
                                    <td class="text-right">
                                        <a href="{{ route('user.tests.result', $test) }}" class="text-sm font-medium text-brand-600 hover:text-brand-700">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div>{{ $tests->links() }}</div>
        @endif
    </div>
</x-layouts.user>
