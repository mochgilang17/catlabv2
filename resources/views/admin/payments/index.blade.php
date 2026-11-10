<x-layouts.admin title="Verifikasi Pembayaran" active="payments">
    <div class="space-y-6">
        <x-page-header title="Verifikasi Pembayaran" subtitle="Cek mutasi DANA / QRIS, lalu setujui atau tolak bukti pembayaran manual." />

        @if(session('success'))
            <x-alert type="success" dismissible>{{ session('success') }}</x-alert>
        @endif
        @if(session('error'))
            <x-alert type="error" dismissible>{{ session('error') }}</x-alert>
        @endif

        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card label="Menunggu Verifikasi" :value="$summary['waiting']" icon="clock" tone="amber" />
            <x-stat-card label="Belum Bayar" :value="$summary['pending']" icon="credit-card" tone="navy" />
            <x-stat-card label="Sudah Dibayar" :value="$summary['paid']" icon="check" tone="green" />
        </div>

        <form method="GET" class="card flex flex-wrap items-end gap-3 p-4">
            <div class="min-w-[180px] flex-1">
                <label class="form-label">Cari</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-input" placeholder="Invoice atau nama pelanggan...">
            </div>
            <div>
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua</option>
                    @foreach(['pending' => 'Menunggu Pembayaran', 'waiting_verification' => 'Menunggu Verifikasi', 'success' => 'Sudah Dibayar', 'rejected' => 'Ditolak', 'expired' => 'Kedaluwarsa'] as $val => $label)
                        <option value="{{ $val }}" {{ request('status') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Metode</label>
                <select name="method" class="form-select">
                    <option value="">Semua</option>
                    @foreach($methods as $key => $label)
                        <option value="{{ $key }}" {{ request('method') === $key ? 'selected' : '' }}>
                            {{ $key === 'transfer_bank' ? 'Transfer DANA' : 'QRIS' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Dari</label>
                <input type="date" name="from" value="{{ request('from') }}" class="form-input">
            </div>
            <div>
                <label class="form-label">Sampai</label>
                <input type="date" name="to" value="{{ request('to') }}" class="form-input">
            </div>
            <button type="submit" class="btn-primary">Filter</button>
            <a href="{{ route('admin.payments.index') }}" class="btn-ghost">Reset</a>
        </form>

        <div class="card">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Pelanggan</th>
                            <th>Produk</th>
                            <th>Harga</th>
                            <th>Kode Unik</th>
                            <th>Total</th>
                            <th>Metode</th>
                            <th>Checkout</th>
                            <th>Konfirmasi</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $trx)
                            <tr>
                                <td class="font-mono text-xs text-slate-500">{{ $trx->invoice_number }}</td>
                                <td class="font-medium text-navy-900">{{ $trx->user?->name ?? '—' }}</td>
                                <td>{{ $trx->package_name }}</td>
                                <td class="whitespace-nowrap">{{ rupiah($trx->amount) }}</td>
                                <td class="font-mono text-xs">{{ $trx->unique_code ? '+' . $trx->unique_code : '—' }}</td>
                                <td class="whitespace-nowrap font-semibold text-navy-900">{{ rupiah($trx->totalPayable()) }}</td>
                                <td class="text-slate-500">{{ $trx->payment_method === 'transfer_bank' ? 'Transfer DANA' : 'QRIS' }}</td>
                                <td class="whitespace-nowrap text-slate-500">{{ $trx->created_at->translatedFormat('d M Y, H:i') }}</td>
                                <td class="whitespace-nowrap text-slate-500">{{ $trx->confirmed_at?->translatedFormat('d M Y, H:i') ?? '—' }}</td>
                                <td><x-status-badge :status="$trx->status" /></td>
                                <td class="text-right">
                                    <a href="{{ route('admin.payments.show', $trx) }}" class="text-sm font-medium text-brand-600 hover:text-brand-700">
                                        {{ $trx->isWaitingVerification() ? 'Verifikasi' : 'Detail' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="py-8 text-center text-slate-500">Tidak ada pembayaran manual.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>{{ $transactions->links() }}</div>
    </div>
</x-layouts.admin>
