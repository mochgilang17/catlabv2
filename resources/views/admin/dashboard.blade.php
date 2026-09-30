<x-layouts.admin title="Dashboard" active="dashboard">
    <div class="space-y-6">
        <x-page-header title="Dashboard" subtitle="Ringkasan statistik dan aktivitas terbaru platform CATLAB." />

        {{-- Statistik Grid --}}
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card label="Total User" :value="$stats['total_users']" icon="users" tone="navy" :hint="$stats['active_users'] . ' user aktif'" />
            <x-stat-card label="Total Soal" :value="$stats['total_questions']" icon="document" tone="brand" />
            <x-stat-card label="Tes Dikerjakan" :value="$stats['total_tests']" icon="clipboard-list" tone="slate" />
            <x-stat-card label="Total Pendapatan" :value="rupiah($stats['revenue'])" icon="currency" tone="green" :hint="$stats['total_transactions'] . ' transaksi sukses'" />
        </div>

        {{-- Chart & Quick Info --}}
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="card p-6 lg:col-span-2 flex flex-col justify-between">
                <div>
                    <h3 class="font-bold text-navy-900">Aktivitas Pengerjaan Tes</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Jumlah peserta menyelesaikan tes dalam 7 hari terakhir</p>
                </div>
                <div class="mt-6 flex h-32 items-end gap-3 pt-4 border-t border-slate-100">
                    @php($max = max(1, collect($chartData)->max('value')))
                    @foreach($chartData as $day)
                        <div class="group relative flex flex-1 flex-col items-center gap-2 h-full justify-end">
                            <span class="text-[10px] font-semibold text-slate-500 opacity-0 group-hover:opacity-100 transition-opacity">{{ $day['value'] }}</span>
                            <div class="w-full rounded-t-lg bg-brand-600 transition-all hover:bg-brand-700"
                                 style="height: {{ max(8, ($day['value'] / $max) * 80) }}%"></div>
                            <span class="text-[11px] font-medium text-slate-400">{{ explode(' ', $day['label'])[0] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card p-6 flex flex-col justify-between">
                <div>
                    <h3 class="font-bold text-navy-900">Paket & Monetisasi</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Ringkasan produk tersedia</p>
                </div>
                <div class="my-6 space-y-4">
                    <div class="flex items-center justify-between rounded-xl bg-slate-50 p-4 border border-slate-100">
                        <span class="text-sm font-medium text-slate-600">Total Paket Tryout</span>
                        <span class="text-xl font-extrabold text-navy-900">{{ $stats['total_packages'] }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-xl bg-slate-50 p-4 border border-slate-100">
                        <span class="text-sm font-medium text-slate-600">Transaksi Sukses</span>
                        <span class="text-xl font-extrabold text-emerald-600">{{ $stats['total_transactions'] }}</span>
                    </div>
                </div>
                <a href="{{ route('admin.transactions.index') }}" class="btn-secondary w-full text-center">Kelola Transaksi</a>
            </div>
        </div>

        {{-- Tabel Aktivitas Terbaru --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50/50 px-6 py-4">
                    <h3 class="font-bold text-navy-900">Tes Terbaru Selesai</h3>
                    <a href="{{ route('admin.results.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Lihat Semua</a>
                </div>
                @if($recentTests->isEmpty())
                    <p class="px-6 py-8 text-center text-sm text-slate-500">Belum ada tes dikerjakan.</p>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Peserta</th><th>Skor</th><th>Waktu</th></tr></thead>
                            <tbody>
                                @foreach($recentTests as $test)
                                    <tr>
                                        <td class="font-semibold text-navy-900">{{ $test->user?->name ?? 'User' }}</td>
                                        <td><span class="badge-navy">{{ number_format($test->score, 0) }}</span></td>
                                        <td class="text-xs text-slate-400">{{ $test->finished_at?->diffForHumans() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50/50 px-6 py-4">
                    <h3 class="font-bold text-navy-900">Transaksi Pembelian Paket</h3>
                    <a href="{{ route('admin.transactions.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Lihat Semua</a>
                </div>
                @if($recentTransactions->isEmpty())
                    <p class="px-6 py-8 text-center text-sm text-slate-500">Belum ada transaksi.</p>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Invoice</th><th>Paket</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach($recentTransactions as $trx)
                                    <tr>
                                        <td class="font-mono text-xs text-slate-500">{{ $trx->invoice_number }}</td>
                                        <td class="font-medium text-navy-900">{{ $trx->package_name }}</td>
                                        <td><x-status-badge :status="$trx->status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.admin>
