<x-layouts.user :title="'Checkout — ' . $package->name">
    <div class="mx-auto max-w-2xl">
        <div class="mb-6">
            <a href="{{ route('user.packages.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#1e3c72] hover:underline">
                <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Paket
            </a>
        </div>

        <h2 class="mb-6 flex items-center gap-2 text-2xl font-bold text-[#1e3c72]">
            <x-icon name="credit-card" class="h-7 w-7" /> Checkout Paket
        </h2>

        <div class="space-y-6">
            {{-- Ringkasan Paket --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="mb-4 font-bold text-[#1e3c72]">Ringkasan Paket</h3>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Nama Paket</dt>
                        <dd class="font-semibold text-slate-800">{{ $package->name }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Kuota Tes</dt>
                        <dd class="font-semibold text-slate-800">{{ $package->quota }} kali</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Masa Aktif</dt>
                        <dd class="font-semibold text-slate-800">Selamanya</dd>
                    </div>
                    <div class="flex justify-between border-t border-slate-100 pt-3">
                        <dt class="font-bold text-slate-800">Total Bayar</dt>
                        <dd class="text-lg font-extrabold text-[#1e3c72]">{{ rupiah($package->price) }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Metode Pembayaran --}}
            <form method="POST" action="{{ route('user.transactions.store', $package) }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                @csrf
                <h3 class="mb-4 font-bold text-[#1e3c72]">Metode Pembayaran</h3>
                <div class="space-y-2.5">
                    @foreach($paymentMethods as $key => $label)
                        <label class="flex cursor-pointer items-center gap-3 rounded-lg border-2 border-slate-200 px-4 py-3 transition-colors hover:bg-slate-50 has-[:checked]:border-[#1e3c72] has-[:checked]:bg-blue-50">
                            <input type="radio" name="payment_method" value="{{ $key }}" required
                                   class="border-slate-300 text-[#1e3c72] focus:ring-[#1e3c72]"
                                   {{ $loop->first ? 'checked' : '' }}>
                            <span class="text-sm font-semibold text-slate-700">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>

                @error('payment_method')
                    <p class="form-error">{{ $message }}</p>
                @enderror

                <div class="mt-6 flex justify-end gap-3">
                    <a href="{{ route('user.packages.index') }}" class="rounded-lg bg-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-300">Batal</a>
                    <button type="submit" class="rounded-lg px-6 py-2.5 text-sm font-bold text-white shadow-sm transition-all hover:-translate-y-0.5"
                            style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
                        Lanjut ke Pembayaran
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.user>
