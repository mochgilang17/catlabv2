<x-layouts.user :title="'Checkout — ' . $package->name">
    <div class="mx-auto max-w-2xl space-y-6">
        <x-page-header :title="'Beli ' . $package->name" subtitle="Isi metode pembayaran untuk melanjutkan." />

        <div class="card p-6">
            <h2 class="font-semibold text-navy-900">Ringkasan Paket</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between">
                    <dt class="text-slate-500">Nama Paket</dt>
                    <dd class="font-medium text-navy-900">{{ $package->name }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-500">Kuota Tes</dt>
                    <dd class="font-medium text-navy-900">{{ $package->quota }} kali</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-500">Masa Berlaku</dt>
                    <dd class="font-medium text-navy-900">{{ $package->valid_days }} hari</dd>
                </div>
                <div class="flex justify-between border-t border-slate-100 pt-3">
                    <dt class="font-semibold text-navy-900">Total Bayar</dt>
                    <dd class="text-lg font-bold text-navy-900">{{ rupiah($package->price) }}</dd>
                </div>
            </dl>
        </div>

        <form method="POST" action="{{ route('user.transactions.store', $package) }}" class="card p-6">
            @csrf
            <h2 class="font-semibold text-navy-900">Metode Pembayaran</h2>
            <div class="mt-4 space-y-2.5">
                @foreach($paymentMethods as $key => $label)
                    <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 px-4 py-3 hover:bg-slate-50">
                        <input type="radio" name="payment_method" value="{{ $key }}" required
                               class="border-slate-300 text-brand-600 focus:ring-brand-500"
                               {{ $loop->first ? 'checked' : '' }}>
                        <span class="text-sm font-medium text-slate-700">{{ $label }}</span>
                    </label>
                @endforeach
            </div>

            @error('payment_method')
                <p class="form-error">{{ $message }}</p>
            @enderror

            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('user.packages.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-brand">Lanjut ke Pembayaran</button>
            </div>
        </form>
    </div>
</x-layouts.user>
