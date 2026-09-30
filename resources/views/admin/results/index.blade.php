<x-layouts.admin title="Hasil Tes" active="results">
    <div class="space-y-6">
        <x-page-header title="Hasil Tes" subtitle="Seluruh hasil tes yang dikerjakan user." />

        <form method="GET" class="card flex flex-wrap items-end gap-3 p-4">
            <div class="min-w-[200px] flex-1">
                <label class="form-label">Cari User</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-input" placeholder="Nama user...">
            </div>
            <button type="submit" class="btn-primary">Filter</button>
        </form>

        <div class="card">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Tanggal</th>
                            <th>Soal</th>
                            <th>Benar</th>
                            <th>Nilai</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tests as $test)
                            <tr>
                                <td class="font-medium text-navy-900">{{ $test->user?->name ?? '—' }}</td>
                                <td class="text-slate-500">{{ $test->finished_at?->translatedFormat('d M Y, H:i') }}</td>
                                <td>{{ $test->total_questions }}</td>
                                <td class="text-emerald-600">{{ $test->correct_count }}</td>
                                <td class="font-semibold text-navy-900">{{ number_format((float) $test->score, 0) }}</td>
                                <td><x-status-badge :status="$test->status" /></td>
                                <td class="text-right">
                                    <a href="{{ route('admin.results.show', $test) }}" class="text-sm font-medium text-brand-600 hover:text-brand-700">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-8 text-center text-slate-500">Tidak ada hasil tes.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>{{ $tests->links() }}</div>
    </div>
</x-layouts.admin>
