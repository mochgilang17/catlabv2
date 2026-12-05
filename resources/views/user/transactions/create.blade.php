@php
    $options = [];
    foreach ($paymentMethods as $key => $label) {
        $options[$key] = [
            'label' => $label,
            'note' => match ($key) {
                'midtrans' => 'Bayar otomatis, kuota aktif langsung.',
                'transfer_bank' => 'Transfer ke rekening CATLAB, lalu unggah bukti. Diverifikasi admin.',
                'qris' => 'Scan QRIS statis CATLAB, lalu unggah bukti. Diverifikasi admin.',
                default => 'Pembayaran diverifikasi admin.',
            },
        ];
    }
@endphp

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
                        <dt class="font-bold text-slate-800">Harga Paket</dt>
                        <dd class="text-lg font-extrabold text-[#1e3c72]">{{ rupiah($package->price) }}</dd>
                    </div>
                    @if(isset($manualMethods['transfer_bank']))
                    <p class="text-xs text-slate-500">
                        @if(setting('manual_unique_code_enabled', '1') === '1')
                            Transfer bank dikenakan kode unik 3 digit agar nominal pesanan mudah dicocokkan admin.
                        @else
                            Transfer bank memakai nominal tepat, tanpa kode unik.
                        @endif
                        Total akhir ditampilkan di halaman pembayaran.
                    </p>
                    @endif                </dl>
            </div>

            {{-- Metode Pembayaran --}}
            <form method="POST" action="{{ route('user.transactions.store', $package) }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
                  x-data="{ submitting: false }" @submit="submitting = true">
                @csrf

                <h3 class="mb-1 font-bold text-[#1e3c72]">Metode Pembayaran</h3>

                @if($options)
                    <p class="mb-4 text-sm text-slate-500">Pilih metode pembayaran yang tersedia di bawah ini.</p>
                    <div class="space-y-2.5">
                        @foreach($options as $key => $opt)
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border-2 border-slate-200 px-4 py-3 transition-colors hover:bg-slate-50 has-[:checked]:border-[#1e3c72] has-[:checked]:bg-blue-50">
                                <input type="radio" name="payment_method" value="{{ $key }}" required
                                       class="mt-0.5 border-slate-300 text-[#1e3c72] focus:ring-[#1e3c72]"
                                       {{ $loop->first ? 'checked' : '' }}>
                                <span>
                                    <span class="block text-sm font-semibold text-slate-700">{{ $opt['label'] }}</span>
                                    <span class="block text-xs text-slate-500">{{ $opt['note'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                @else
                    <div class="mt-3 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-4">
                        <x-icon name="information-circle" class="mt-0.5 h-5 w-5 shrink-0 text-amber-500" />
                        <div>
                            <p class="text-sm font-semibold text-amber-800">Metode pembayaran belum tersedia</p>
                            <p class="mt-1 text-sm text-amber-700">
                                Admin belum mengaktifkan metode pembayaran apa pun. Silakan hubungi kami via WhatsApp.
                            </p>
                        </div>
                    </div>
                @endif

                @error('payment_method')
                    <p class="form-error mt-2">{{ $message }}</p>
                @enderror

                <div class="mt-6 flex justify-end gap-3">
                    <a href="{{ route('user.packages.index') }}" class="rounded-lg bg-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-300">Batal</a>
                    @if($options)
                        <button type="submit" x-bind:disabled="submitting"
                                class="rounded-lg px-6 py-2.5 text-sm font-bold text-white shadow-sm transition-all hover:-translate-y-0.5 disabled:opacity-60"
                                style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
                            <span x-show="!submitting">Lanjut ke Pembayaran</span>
                            <span x-show="submitting" x-cloak>Memproses...</span>
                        </button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</x-layouts.user>
