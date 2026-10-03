<x-layouts.user title="Detail Pembelian">
    <div class="mx-auto max-w-2xl">
        <div class="mb-6">
            <a href="{{ route('user.transactions.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#1e3c72] hover:underline">
                <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Riwayat
            </a>
        </div>

        @if(session('success'))
            <x-alert type="success" class="mb-6">{{ session('success') }}</x-alert>
        @endif
        @if(session('error'))
            <x-alert type="error" class="mb-6">{{ session('error') }}</x-alert>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between px-6 py-4 text-white" style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
                <div>
                    <h3 class="font-bold">Detail Transaksi</h3>
                    <p class="font-mono text-xs text-white/80">{{ $transaction->invoice_number }}</p>
                </div>
                <x-status-badge :status="$transaction->status" />
            </div>

            <dl class="divide-y divide-slate-100 px-6">
                <div class="flex justify-between py-4 text-sm">
                    <dt class="text-slate-500">Paket</dt>
                    <dd class="font-semibold text-slate-800">{{ $transaction->package_name }}</dd>
                </div>
                <div class="flex justify-between py-4 text-sm">
                    <dt class="text-slate-500">Metode Pembayaran</dt>
                    <dd class="font-semibold text-slate-800">{{ config('catlab.payment_methods.' . $transaction->payment_method, $transaction->payment_method) }}</dd>
                </div>
                <div class="flex justify-between py-4 text-sm">
                    <dt class="text-slate-500">Jumlah</dt>
                    <dd class="text-lg font-extrabold text-[#1e3c72]">{{ rupiah($transaction->amount) }}</dd>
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
                            <button type="submit" class="rounded-lg bg-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-300">Batalkan</button>
                        </form>
                        <form method="POST" action="{{ route('user.transactions.pay', $transaction) }}">
                            @csrf
                            <button type="submit" class="rounded-lg px-6 py-2.5 text-sm font-bold text-white shadow-sm transition-all hover:-translate-y-0.5"
                                    style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                                Bayar Sekarang
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-layouts.user>
