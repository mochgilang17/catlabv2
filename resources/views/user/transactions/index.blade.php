<x-layouts.user title="Pembelian">
    <div class="mb-6">
        <a href="{{ route('user.dashboard') }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#1e3c72] hover:underline">
            <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Dashboard
        </a>
    </div>

    <div class="mb-8 flex items-center justify-between">
        <div>
            <h2 class="flex items-center gap-2 text-2xl font-bold text-[#1e3c72]">
                <x-icon name="credit-card" class="h-7 w-7" /> Paket Saya & Riwayat Pembelian
            </h2>
            <p class="mt-1 text-slate-600">Daftar paket yang Anda miliki dan transaksi pembelian.</p>
        </div>
        <a href="{{ route('user.packages.index') }}"
           class="inline-flex items-center gap-2 rounded-lg px-5 py-2.5 text-sm font-bold text-white shadow-sm"
           style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
            <x-icon name="plus" class="h-4 w-4" /> Beli Paket
        </a>
    </div>

    @isset($activePackages)
        @if($activePackages->isNotEmpty())
            <h3 class="mb-3 text-lg font-bold text-[#1e3c72]">Paket Aktif Saya</h3>
            <div class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($activePackages as $up)
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
                        <div class="flex items-center justify-between">
                            <h4 class="font-bold text-slate-800">{{ $up->package?->name }}</h4>
                            <span class="rounded-full bg-emerald-500 px-2 py-0.5 text-xs font-semibold text-white">Aktif</span>
                        </div>
                        <p class="mt-2 text-sm text-slate-600">Sisa kuota: <strong>{{ $up->quotaLeft() }}</strong> tes</p>
                    </div>
                @endforeach
            </div>
        @endif
    @endisset

    @if(session('success'))
        <x-alert type="success" dismissible class="mb-6">{{ session('success') }}</x-alert>
    @endif
    @if(session('error'))
        <x-alert type="error" dismissible class="mb-6">{{ session('error') }}</x-alert>
    @endif

    @if($transactions->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
            <x-icon name="credit-card" class="mx-auto h-12 w-12 text-slate-300" />
            <h3 class="mt-4 font-bold text-slate-700">Belum ada transaksi</h3>
            <p class="mt-1 text-sm text-slate-500">Riwayat pembelian paket Anda akan tampil di sini.</p>
            <a href="{{ route('user.packages.index') }}"
               class="mt-5 inline-flex items-center gap-2 rounded-lg px-5 py-2.5 text-sm font-bold text-white"
               style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
                Lihat Paket
            </a>
        </div>
    @else
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead style="background:#f8f9fa;">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Invoice</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Paket</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Jumlah</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Metode</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Status</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Tanggal</th>
                            <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($transactions as $trx)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-mono text-xs text-slate-500">{{ $trx->invoice_number }}</td>
                                <td class="px-5 py-3 font-semibold text-slate-800">{{ $trx->package_name }}</td>
                                <td class="px-5 py-3 text-slate-700">{{ rupiah($trx->amount) }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ config('catlab.payment_methods.' . $trx->payment_method, $trx->payment_method) }}</td>
                                <td class="px-5 py-3"><x-status-badge :status="$trx->status" /></td>
                                <td class="px-5 py-3 text-slate-500">{{ $trx->created_at->translatedFormat('d M Y, H:i') }}</td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('user.transactions.show', $trx) }}" class="font-semibold text-[#1e3c72] hover:underline">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-6">{{ $transactions->links() }}</div>
    @endif
</x-layouts.user>
