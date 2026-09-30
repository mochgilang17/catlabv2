<x-layouts.admin :title="'Transaksi ' . $transaction->invoice_number" active="transactions">
    <div class="mx-auto max-w-2xl space-y-6">
        @if(session('success'))
            <x-alert type="success" dismissible>{{ session('success') }}</x-alert>
        @endif
        @if(session('error'))
            <x-alert type="error" dismissible>{{ session('error') }}</x-alert>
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
                <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">User</dt><dd class="font-medium text-navy-900">{{ $transaction->user?->name }}</dd></div>
                <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">Email</dt><dd class="text-slate-700">{{ $transaction->user?->email }}</dd></div>
                <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">Paket</dt><dd class="font-medium text-navy-900">{{ $transaction->package_name }}</dd></div>
                <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">Metode</dt><dd class="text-slate-700">{{ config('catlab.payment_methods.' . $transaction->payment_method, $transaction->payment_method) }}</dd></div>
                <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">Jumlah</dt><dd class="text-lg font-bold text-navy-900">{{ rupiah($transaction->amount) }}</dd></div>
                <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">Dibuat</dt><dd class="text-slate-700">{{ $transaction->created_at->translatedFormat('d F Y, H:i') }}</dd></div>
                @if($transaction->paid_at)
                    <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">Dibayar</dt><dd class="text-slate-700">{{ $transaction->paid_at->translatedFormat('d F Y, H:i') }}</dd></div>
                @endif
                @if($transaction->notes)
                    <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">Catatan</dt><dd class="text-slate-700">{{ $transaction->notes }}</dd></div>
                @endif
            </dl>

            @if($transaction->isPending())
                <div class="border-t border-slate-200 bg-slate-50 px-6 py-5">
                    <div class="flex flex-wrap justify-end gap-3">
                        <form method="POST" action="{{ route('admin.transactions.fail', $transaction) }}">
                            @csrf
                            <button type="submit" class="btn-secondary">Tandai Gagal</button>
                        </form>
                        <form method="POST" action="{{ route('admin.transactions.confirm', $transaction) }}">
                            @csrf
                            <button type="submit" class="btn-brand">Konfirmasi Pembayaran</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>

        <a href="{{ route('admin.transactions.index') }}" class="btn-ghost">
            <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
        </a>
    </div>
</x-layouts.admin>
