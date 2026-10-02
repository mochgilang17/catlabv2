<x-layouts.admin title="Preview Import Soal" active="questions">
    <div class="space-y-6">
        <x-page-header title="Preview Import Soal"
                       subtitle="Periksa hasil pembacaan CSV sebelum menyimpan ke bank soal.">
            <x-slot:actions>
                <a href="{{ route('admin.questions.index') }}" class="btn-secondary btn-sm">
                    <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
                </a>
            </x-slot:actions>
        </x-page-header>

        @php
            $validRows = collect($rows)->whereNull('error');
            $invalidRows = collect($rows)->whereNotNull('error');
            $totalOptions = $validRows->sum(fn ($row) => count($row['options']));
        @endphp

        <div class="grid gap-4 sm:grid-cols-4">
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">File</p>
                <p class="mt-1 truncate text-sm font-semibold text-navy-900" title="{{ $originalName }}">{{ $originalName }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Total Baris</p>
                <p class="mt-1 text-2xl font-extrabold text-navy-900">{{ count($rows) }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wider text-emerald-500">Siap Import</p>
                <p class="mt-1 text-2xl font-extrabold text-emerald-600">{{ $validRows->count() }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wider text-red-400">Bermasalah</p>
                <p class="mt-1 text-2xl font-extrabold text-red-600">{{ $invalidRows->count() }}</p>
            </div>
        </div>

        @if($invalidRows->isNotEmpty())
            <x-alert type="error" title="Perhatian">
                {{ $invalidRows->count() }} baris bermasalah <strong>tidak akan diimpor</strong>. Perbaiki CSV lalu unggah ulang bila perlu.
            </x-alert>
        @endif

        <div class="card">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th class="w-16">Baris</th>
                            <th>Pertanyaan</th>
                            <th>Kategori</th>
                            <th>Skema</th>
                            <th class="w-16 text-center">Opsi</th>
                            <th class="w-32">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            <tr class="{{ $row['error'] ? 'bg-red-50/60' : '' }}">
                                <td class="text-slate-400">#{{ $row['line'] }}</td>
                                <td class="max-w-md">
                                    <p class="line-clamp-2 text-navy-900">{{ $row['question_text'] ?: '—' }}</p>
                                    @if($row['explanation'])
                                        <p class="mt-1 line-clamp-1 text-xs text-slate-400">Pembahasan: {{ $row['explanation'] }}</p>
                                    @endif
                                </td>
                                <td>
                                    <div class="text-slate-700">{{ $row['category'] ?: '—' }}</div>
                                    @if($row['subcategory'])
                                        <div class="text-xs text-slate-400">{{ $row['subcategory'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge-{{ $row['scoring_type'] === 'weighted' ? 'brand' : 'slate' }}">
                                        {{ $row['scoring_type'] === 'weighted' ? 'Berbobot' : 'PG' }}
                                    </span>
                                </td>
                                <td class="text-center">{{ count($row['options']) }}</td>
                                <td>
                                    @if($row['error'])
                                        <span class="badge-red" title="{{ $row['error'] }}">
                                            <x-icon name="exclamation" class="h-3 w-3" /> {{ $row['error'] }}
                                        </span>
                                    @else
                                        <span class="badge-green"><x-icon name="check" class="h-3 w-3" /> Siap</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-slate-500">
                Akan mengimpor <strong>{{ $validRows->count() }}</strong> soal dengan total <strong>{{ $totalOptions }}</strong> opsi jawaban.
            </p>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.questions.index') }}" class="btn-secondary">Batal</a>
                <form method="POST" action="{{ route('admin.questions.import.confirm') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <button type="submit" class="btn-brand" @disabled($validRows->isEmpty())>
                        <x-icon name="check" class="h-4 w-4" /> Konfirmasi Import
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
