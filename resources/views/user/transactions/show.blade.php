<x-layouts.user title="Detail Pembelian" active="transactions">
    <div class="mx-auto max-w-2xl space-y-6">
        @if(session('success'))
            <x-alert type="success">{{ session('success') }}</x-alert>
        @endif
        @if(session('error'))
            <x-alert type="error">{{ session('error') }}</x-alert>
        @endif

        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-6 py-4">
                <div>
                    <h1 class="font-bold text-navy-900">Detail Transaksi</h1>
                    <p class="font-mono text-xs text-slate-500">{{ $transaction->invoice_number }}</p>
                </div>
                <x-status-badge :status="$transaction->status" />
            </div>

            <dl class="divide-y divide-slate-100 px-6">
                <div class="flex justify-between py-4 text-sm">
                    <dt class="text-slate-500">Paket</dt>
                    <dd class="font-medium text-navy-900">{{ $transaction->package_name }}</dd>
                </div>
                <div class="flex justify-between py-4 text-sm">
                    <dt class="text-slate-500">Metode Pembayaran</dt>
                    <dd class="font-medium text-navy-900">{{ config('catlab.payment_methods.' . $transaction->payment_method, $transaction->payment_method) }}</dd>
                </div>
                <div class="flex justify-between py-4 text-sm">
                    <dt class="text-slate-500">Jumlah</dt>
                    <dd class="text-lg font-bold text-navy-900">{{ rupiah($transaction->amount) }}</dd>
                </div>
                <div class="flex justify-between py-4 text-sm">
                    <dt class="text-slate-500">Dibuat</dt>
                    <dd class="text-slate-700">{{ $transaction->created_at->translatedFormat('d F Y, H:i') }}</dd>
                </div>
                @if($transaction->paid_at)
                    <div class="flex justify-between py-4 text-sm">
                        <dt class="text-slate-500">Dibayar</dt>
                        <dd class="text-slate-700">{{ $transaction->paid_at->translatedFormat('d F Y, H:i') }}</dd>
                    </div>
                @endif
                @if($transaction->expires_at && $transaction->isPending())
                    <div class="flex justify-between py-4 text-sm">
                        <dt class="text-slate-500">Batas Pembayaran</dt>
                        <dd class="text-slate-700">{{ $transaction->expires_at->translatedFormat('d F Y, H:i') }}</dd>
                    </div>
                @endif
            </dl>

            @if($transaction->isPending())
                <div class="border-t border-slate-200 bg-slate-50 px-6 py-5">
                    <x-alert type="info" title="Simulasi Pembayaran">
                        Tekan tombol <span class="font-semibold">Bayar Sekarang</span> untuk menyelesaikan pembayaran.
                        Kuota tes akan otomatis ditambahkan setelah pembayaran berhasil.
                    </x-alert>

                    <div class="mt-4 flex flex-wrap justify-end gap-3">
                        <form method="POST" action="{{ route('user.transactions.cancel', $transaction) }}">
                            @csrf
                            <button type="submit" class="btn-secondary">Batalkan</button>
                        </form>
                        <form method="POST" action="{{ route('user.transactions.pay', $transaction) }}">
                            @csrf
                            <button type="submit" class="btn-brand">Bayar Sekarang</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>

        <div class="flex justify-start">
            <a href="{{ route('user.transactions.index') }}" class="btn-ghost">
                <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Riwayat
            </a>
        </div>
    </div>
</x-layouts.user>
