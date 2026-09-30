<x-layouts.user title="Pembelian" active="transactions">
    <div class="space-y-6">
        <x-page-header title="Riwayat Pembelian" subtitle="Daftar transaksi paket yang pernah Anda lakukan.">
            <x-slot:actions>
                <a href="{{ route('user.packages.index') }}" class="btn-brand">
                    <x-icon name="plus" class="h-4 w-4" /> Beli Paket
                </a>
            </x-slot:actions>
        </x-page-header>

        @if(session('success'))
            <x-alert type="success" dismissible>{{ session('success') }}</x-alert>
        @endif
        @if(session('error'))
            <x-alert type="error" dismissible>{{ session('error') }}</x-alert>
        @endif

        @if($transactions->isEmpty())
            <x-empty-state icon="credit-card" title="Belum ada transaksi" description="Riwayat pembelian paket Anda akan tampil di sini.">
                <a href="{{ route('user.packages.index') }}" class="btn-brand">Lihat Paket</a>
            </x-empty-state>
        @else
            <div class="card">
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Paket</th>
                                <th>Jumlah</th>
                                <th>Metode</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($transactions as $trx)
                                <tr>
                                    <td class="font-mono text-xs text-slate-500">{{ $trx->invoice_number }}</td>
                                    <td class="font-medium text-navy-900">{{ $trx->package_name }}</td>
                                    <td>{{ rupiah($trx->amount) }}</td>
                                    <td>{{ config('catlab.payment_methods.' . $trx->payment_method, $trx->payment_method) }}</td>
                                    <td><x-status-badge :status="$trx->status" /></td>
                                    <td class="text-slate-500">{{ $trx->created_at->translatedFormat('d M Y, H:i') }}</td>
                                    <td class="text-right">
                                        <a href="{{ route('user.transactions.show', $trx) }}" class="text-sm font-medium text-brand-600 hover:text-brand-700">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div>{{ $transactions->links() }}</div>
        @endif
    </div>
</x-layouts.user>
