<x-layouts.user title="Dashboard" active="dashboard">
    <div class="space-y-6">
        {{-- Sapaan --}}
        <div class="card p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-bold text-navy-900">Selamat datang, {{ auth()->user()->name }}</h1>
                    <p class="mt-1 text-sm text-slate-500">Pantau kesiapan tes Anda dan mulai latihan baru.</p>
                </div>
                @if($stats['quota_left'] > 0)
                    <a href="{{ route('user.tests.create') }}" class="btn-brand shrink-0">
                        <x-icon name="play" class="h-4 w-4" /> Mulai Tes
                    </a>
                @else
                    <a href="{{ route('user.packages.index') }}" class="btn-brand shrink-0">
                        <x-icon name="cube" class="h-4 w-4" /> Beli Paket
                    </a>
                @endif
            </div>
        </div>

        @if(session('success'))
            <x-alert type="success" dismissible>{{ session('success') }}</x-alert>
        @endif

        {{-- Statistik --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card label="Kuota Tersisa" :value="$stats['quota_left']" icon="play" tone="brand" :hint="$stats['free_left'] . ' gratis, ' . $stats['paid_left'] . ' berbayar'" />
            <x-stat-card label="Tes Gratis Terpakai" :value="$stats['free_used'] . ' / ' . $stats['free_total']" icon="clipboard-list" tone="navy" />
            <x-stat-card label="Total Tes Dikerjakan" :value="$stats['tests_taken']" icon="chart" tone="slate" />
            <x-stat-card label="Nilai Terbaik" :value="$bestScore ? number_format((float) $bestScore, 0) : '—'" icon="trophy" tone="amber" />
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            {{-- Riwayat terakhir --}}
            <div class="card lg:col-span-2">
                <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                    <h2 class="font-semibold text-navy-900">Riwayat Tes Terakhir</h2>
                    <a href="{{ route('user.tests.index') }}" class="text-sm font-medium text-brand-600 hover:text-brand-700">Lihat semua</a>
                </div>

                @if($recentTests->isEmpty())
                    <div class="p-6">
                        <x-empty-state icon="clipboard-list" title="Belum ada riwayat tes" description="Mulai tes pertama Anda untuk melihat hasil di sini.">
                            <a href="{{ route('user.tests.create') }}" class="btn-brand">Mulai Tes</a>
                        </x-empty-state>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Soal</th>
                                    <th>Nilai</th>
                                    <th>Waktu</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentTests as $test)
                                    <tr>
                                        <td>{{ $test->finished_at?->translatedFormat('d M Y, H:i') }}</td>
                                        <td>{{ $test->total_questions }}</td>
                                        <td>
                                            <span class="font-semibold text-navy-900">{{ number_format((float) $test->score, 0) }}</span>
                                        </td>
                                        <td class="text-slate-500">{{ $test->durationFormatted() }}</td>
                                        <td class="text-right">
                                            <a href="{{ route('user.tests.result', $test) }}" class="text-sm font-medium text-brand-600 hover:text-brand-700">Detail</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Panel samping --}}
            <div class="space-y-6">
                {{-- Nilai terakhir --}}
                <div class="card p-6">
                    <h2 class="font-semibold text-navy-900">Nilai Terakhir</h2>
                    @if($lastTest)
                        <p class="mt-4 text-4xl font-extrabold tracking-tight text-navy-900">{{ number_format((float) $lastTest->score, 0) }}</p>
                        <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                            <div class="rounded-lg bg-slate-50 py-2">
                                <p class="text-xs text-slate-500">TWK</p>
                                <p class="font-semibold text-navy-900">{{ number_format((float) $lastTest->score_twk, 0) }}</p>
                            </div>
                            <div class="rounded-lg bg-slate-50 py-2">
                                <p class="text-xs text-slate-500">TIU</p>
                                <p class="font-semibold text-navy-900">{{ number_format((float) $lastTest->score_tiu, 0) }}</p>
                            </div>
                            <div class="rounded-lg bg-slate-50 py-2">
                                <p class="text-xs text-slate-500">TKP</p>
                                <p class="font-semibold text-navy-900">{{ number_format((float) $lastTest->score_tkp, 0) }}</p>
                            </div>
                        </div>
                    @else
                        <p class="mt-3 text-sm text-slate-500">Belum ada tes yang dikerjakan.</p>
                    @endif
                </div>

                {{-- Paket aktif --}}
                <div class="card p-6">
                    <h2 class="font-semibold text-navy-900">Paket Aktif</h2>
                    @if($activePackage)
                        <p class="mt-3 font-semibold text-navy-900">{{ $activePackage->package->name }}</p>
                        <p class="mt-1 text-sm text-slate-500">
                            Sisa {{ $activePackage->quotaLeft() }} tes
                            @if($activePackage->expires_at)
                                &middot; berlaku sampai {{ $activePackage->expires_at->translatedFormat('d M Y') }}
                            @endif
                        </p>
                        <span class="badge-green mt-3">Aktif</span>
                    @else
                        <p class="mt-3 text-sm text-slate-500">Anda belum memiliki paket aktif.</p>
                        <a href="{{ route('user.packages.index') }}" class="btn-secondary btn-sm mt-4">Lihat Paket</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.user>
