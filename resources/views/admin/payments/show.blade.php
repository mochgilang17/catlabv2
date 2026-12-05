<x-layouts.admin :title="'Verifikasi ' . $transaction->invoice_number" active="payments">
    <div class="mx-auto max-w-3xl space-y-6" x-data="{ approveOpen: false }">
        @if(session('success'))
            <x-alert type="success" dismissible>{{ session('success') }}</x-alert>
        @endif
        @if(session('error'))
            <x-alert type="error" dismissible>{{ session('error') }}</x-alert>
        @endif

        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-6 py-4">
                <div>
                    <h1 class="font-bold text-navy-900">Verifikasi Pembayaran</h1>
                    <p class="font-mono text-xs text-slate-500">{{ $transaction->invoice_number }}</p>
                </div>
                <x-status-badge :status="$transaction->status" />
            </div>

            <dl class="divide-y divide-slate-100 px-6">
                <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">Pelanggan</dt><dd class="font-medium text-navy-900">{{ $transaction->user?->name ?? '—' }}</dd></div>
                <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">Email</dt><dd class="text-slate-700">{{ $transaction->user?->email ?? '—' }}</dd></div>
                <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">Produk</dt><dd class="font-medium text-navy-900">{{ $transaction->package_name }}</dd></div>
                <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">Metode</dt><dd class="text-slate-700">{{ config('catlab.payment_methods.' . $transaction->payment_method, $transaction->payment_method) }}</dd></div>
                <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">Harga Produk</dt><dd class="text-slate-700">{{ rupiah($transaction->amount) }}</dd></div>
                <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">Kode Unik</dt><dd class="font-mono text-slate-700">{{ $transaction->unique_code ? '+' . $transaction->unique_code : '—' }}</dd></div>
                <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">Total Harus Dibayar</dt><dd class="text-lg font-bold text-navy-900">{{ rupiah($transaction->totalPayable()) }}</dd></div>
                <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">Checkout</dt><dd class="text-slate-700">{{ $transaction->created_at->translatedFormat('d F Y, H:i') }}</dd></div>
                <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">Batas Bayar</dt><dd class="text-slate-700">{{ $transaction->expires_at?->translatedFormat('d F Y, H:i') ?? '—' }}</dd></div>
                <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">Konfirmasi Dikirim</dt><dd class="text-slate-700">{{ $transaction->confirmed_at?->translatedFormat('d F Y, H:i') ?? '—' }}</dd></div>
                @if($transaction->payment_reference)
                    <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">No. Referensi</dt><dd class="font-mono text-slate-700">{{ $transaction->payment_reference }}</dd></div>
                @endif
                @if($transaction->payment_note)
                    <div class="flex justify-between gap-6 py-4 text-sm"><dt class="shrink-0 text-slate-500">Catatan Pelanggan</dt><dd class="text-right text-slate-700">{{ $transaction->payment_note }}</dd></div>
                @endif
                @if($transaction->rejection_reason)
                    <div class="flex justify-between gap-6 py-4 text-sm"><dt class="shrink-0 text-slate-500">Alasan Ditolak</dt><dd class="text-right text-red-600">{{ $transaction->rejection_reason }}</dd></div>
                @endif
                @if($transaction->verifier)
                    <div class="flex justify-between py-4 text-sm"><dt class="text-slate-500">Diverifikasi Oleh</dt><dd class="text-slate-700">{{ $transaction->verifier->name }} · {{ $transaction->verified_at?->translatedFormat('d F Y, H:i') }}</dd></div>
                @endif
            </dl>
        </div>

        {{-- Bukti pembayaran --}}
        <div class="card p-6">
            <h2 class="mb-3 font-bold text-navy-900">Bukti Pembayaran</h2>
            @if($transaction->payment_proof_path)
                <a href="{{ route('admin.payments.proof', $transaction) }}" target="_blank" rel="noopener">
                    <img src="{{ route('admin.payments.proof', $transaction) }}" alt="Bukti pembayaran {{ $transaction->invoice_number }}"
                         class="max-h-[420px] w-auto rounded-xl border border-slate-200 object-contain">
                </a>
                <p class="mt-2 text-xs text-slate-500">Klik gambar untuk membuka ukuran penuh. Cocokkan dengan mutasi rekening bank sebelum menyetujui.</p>
            @else
                <p class="text-sm text-slate-500">Pelanggan belum mengunggah bukti pembayaran.</p>
            @endif
        </div>

        {{-- Aksi --}}
        @if(in_array($transaction->status, ['waiting_verification', 'pending', 'expired', 'rejected'], true))
            <div class="card space-y-4 p-6">
                <h2 class="font-bold text-navy-900">Keputusan Verifikasi</h2>
                <p class="text-sm text-slate-600">
                    Periksa dulu mutasi rekening bank / riwayat transaksi QRIS di aplikasi merchant. Jangan menyetujui sebelum dana benar-benar masuk.
                </p>

                <div class="flex flex-wrap justify-end gap-3">
                    <button type="button" class="btn-secondary" @click="approveOpen = true">Setujui Pembayaran</button>
                </div>

                <form method="POST" action="{{ route('admin.payments.reject', $transaction) }}" class="space-y-3 border-t border-slate-200 pt-4">
                    @csrf
                    <label for="reason" class="form-label">Tolak Pembayaran — alasan wajib diisi</label>
                    <textarea id="reason" name="reason" rows="2" class="form-textarea" maxlength="500"
                              placeholder="Mis. nominal tidak sesuai, bukti tidak terbaca, dana tidak ditemukan di mutasi">{{ old('reason') }}</textarea>
                    @error('reason') <p class="form-error">{{ $message }}</p> @enderror
                    <div class="flex justify-end">
                        <button type="submit" class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-700"
                                onclick="return confirm('Tolak bukti pembayaran ini? Pelanggan bisa mengirim bukti baru.')">
                            Tolak Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Dialog konfirmasi approval --}}
        <div x-show="approveOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4" @keydown.escape.window="approveOpen = false">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl" @click.outside="approveOpen = false">
                <h3 class="text-lg font-bold text-navy-900">Konfirmasi Persetujuan</h3>
                <p class="mt-2 text-sm text-slate-600">
                    Kamu akan menandai <span class="font-mono font-semibold">{{ $transaction->invoice_number }}</span> sebagai
                    <strong>PAID</strong> senilai <strong>{{ rupiah($transaction->totalPayable()) }}</strong> dan mengaktifkan kuota paket untuk pelanggan.
                </p>
                <label class="mt-4 flex items-start gap-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
                    <input type="checkbox" x-model="checked" class="mt-0.5 rounded border-amber-300 text-amber-600 focus:ring-amber-500">
                    <span>Saya sudah memeriksa mutasi rekening bank dan memastikan dana benar-benar diterima.</span>
                </label>
                <form method="POST" action="{{ route('admin.payments.approve', $transaction) }}" class="mt-5 flex justify-end gap-3">
                    @csrf
                    <button type="button" class="btn-ghost" @click="approveOpen = false">Batal</button>
                    <button type="submit" class="btn-brand" x-bind:disabled="!checked" x-bind:class="!checked ? 'opacity-50 cursor-not-allowed' : ''">
                        Ya, Setujui &amp; Aktifkan
                    </button>
                </form>
            </div>
        </div>

        {{-- Riwayat status --}}
        <div class="card p-6">
            <h2 class="mb-4 font-bold text-navy-900">Riwayat Tindakan</h2>
            <ol class="space-y-3">
                @forelse($transaction->statusLogs->sortByDesc('created_at') as $log)
                    <li class="flex gap-3 text-sm">
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-brand-500"></span>
                        <div>
                            <p class="text-slate-700">
                                <span class="font-semibold">{{ $log->from_status ?? '—' }}</span>
                                <span class="text-slate-400">→</span>
                                <span class="font-semibold text-navy-900">{{ $log->to_status }}</span>
                                @if($log->actor)
                                    <span class="text-slate-500">oleh {{ $log->actor->name }}</span>
                                @else
                                    <span class="text-slate-500">oleh sistem</span>
                                @endif
                            </p>
                            @if($log->note)
                                <p class="text-xs text-slate-500">{{ $log->note }}</p>
                            @endif
                            <p class="text-xs text-slate-400">{{ $log->created_at?->translatedFormat('d F Y, H:i') }}</p>
                        </div>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Belum ada riwayat.</li>
                @endforelse
            </ol>
        </div>

        <a href="{{ route('admin.payments.index') }}" class="btn-ghost">
            <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
        </a>
    </div>
</x-layouts.admin>
