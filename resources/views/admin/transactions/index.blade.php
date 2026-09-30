<x-layouts.admin title="Transaksi" active="transactions">
    <div class="space-y-6">
        <x-page-header title="Transaksi" subtitle="Pantau dan kelola seluruh transaksi pembelian paket." />

        @if(session('success'))
            <x-alert type="success" dismissible>{{ session('success') }}</x-alert>
        @endif
        @if(session('error'))
            <x-alert type="error" dismissible>{{ session('error') }}</x-alert>
        @endif

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card label="Total Transaksi" :value="$summary['total']" icon="credit-card" tone="navy" />
            <x-stat-card label="Berhasil" :value="$summary['success']" icon="check" tone="green" />
            <x-stat-card label="Pending" :value="$summary['pending']" icon="clock" tone="amber" />
            <x-stat-card label="Pendapatan" :value="rupiah($summary['revenue'])" icon="currency" tone="green" />
        </div>

        <form method="GET" class="card flex flex-wrap items-end gap-3 p-4">
            <div class="min-w-[200px] flex-1">
                <label class="form-label">Cari</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-input" placeholder="Invoice atau nama user...">
            </div>
            <div>
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua</option>
                    @foreach(['pending' => 'Pending', 'success' => 'Berhasil', 'failed' => 'Gagal', 'expired' => 'Expired'] as $val => $label)
                        <option value="{{ $val }}" {{ request('status') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-primary">Filter</button>
        </form>

        <div class="card">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>User</th>
                            <th>Paket</th>
                            <th>Jumlah</th>
                            <th>Metode</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $trx)
                            <tr>
                                <td class="font-mono text-xs text-slate-500">{{ $trx->invoice_number }}</td>
                                <td class="font-medium text-navy-900">{{ $trx->user?->name ?? '—' }}</td>
                                <td>{{ $trx->package_name }}</td>
                                <td>{{ rupiah($trx->amount) }}</td>
                                <td class="text-slate-500">{{ config('catlab.payment_methods.' . $trx->payment_method, $trx->payment_method) }}</td>
                                <td><x-status-badge :status="$trx->status" /></td>
                                <td class="text-slate-500">{{ $trx->created_at->translatedFormat('d M Y, H:i') }}</td>
                                <td class="text-right">
                                    <a href="{{ route('admin.transactions.show', $trx) }}" class="text-sm font-medium text-brand-600 hover:text-brand-700">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="py-8 text-center text-slate-500">Tidak ada transaksi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>{{ $transactions->links() }}</div>
    </div>
</x-layouts.admin>
