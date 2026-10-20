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
                    <dd class="font-semibold text-slate-800">
                        @if($transaction->payment_method === 'midtrans')
                            Midtrans (Payment Gateway)
                        @else
                            {{ config('catlab.payment_methods.' . $transaction->payment_method, $transaction->payment_method) }}
                        @endif
                    </dd>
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
                    @if($midtransEnabled && $transaction->midtrans_snap_token)
                        {{-- Midtrans Aktif: Tombol Bayar via Snap popup --}}
                        <div class="mb-4 rounded-xl border border-blue-200 bg-blue-50 p-4">
                            <p class="text-sm font-semibold text-blue-900">Pembayaran Online via Midtrans</p>
                            <p class="mt-1 text-xs text-blue-700">
                                Klik tombol <strong>Bayar Sekarang</strong> untuk menyelesaikan transaksi via Midtrans Snap.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-3">
                            <form method="POST" action="{{ route('user.transactions.cancel', $transaction) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-300">Batalkan</button>
                            </form>
                            <button type="button" id="pay-button"
                                    class="rounded-lg px-6 py-2.5 text-sm font-bold text-white shadow-sm transition-all hover:-translate-y-0.5"
                                    style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
                                Bayar Sekarang
                            </button>
                        </div>
                    @else
                        {{-- Midtrans Belum Aktif (Disabled) --}}
                        <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4">
                            <div class="flex items-start gap-3">
                                <x-icon name="information-circle" class="mt-0.5 h-5 w-5 shrink-0 text-amber-500" />
                                <div>
                                    <p class="text-sm font-semibold text-amber-900">Payment Gateway Segera Hadir</p>
                                    <p class="mt-1 text-xs text-amber-700">
                                        Pembayaran otomatis via Midtrans saat ini sedang dalam proses konfigurasi.
                                        Untuk konfirmasi manual atau aktivasi kuota lebih cepat, silakan hubungi kami via WhatsApp dengan menyertakan nomor invoice:
                                        <span class="font-mono font-bold">{{ $transaction->invoice_number }}</span>.
                                    </p>
                                </div>
                            </div>
                        </div>

                        @php
                            $waNumber = preg_replace('/\D/', '', setting('whatsapp_number', '08116018979'));
                            if (str_starts_with($waNumber, '0')) {
                                $waNumber = '62' . substr($waNumber, 1);
                            }
                            $waMessage = urlencode("Halo admin, saya ingin konfirmasi pembayaran paket CATLAB:\n\nInvoice: {$transaction->invoice_number}\nPaket: {$transaction->package_name}\nNominal: " . rupiah($transaction->amount));
                        @endphp

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <form method="POST" action="{{ route('user.transactions.cancel', $transaction) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-300">Batalkan</button>
                            </form>

                            <div class="flex flex-wrap items-center gap-2">
                                {{-- Tombol Bayar disabled --}}
                                <button type="button" disabled
                                        class="cursor-not-allowed rounded-lg bg-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-500 opacity-60"
                                        title="Payment gateway sedang disiapkan">
                                    Bayar Otomatis (Segera Hadir)
                                </button>

                                {{-- Opsi hubungi via WA --}}
                                @if($waNumber)
                                    <a href="https://wa.me/{{ $waNumber }}?text={{ $waMessage }}"
                                       target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-bold text-white shadow-sm transition-all hover:-translate-y-0.5"
                                       style="background: #25D366;">
                                        Konfirmasi via WhatsApp
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    @if($midtransEnabled && $transaction->midtrans_snap_token)
        @push('scripts')
            <script src="{{ config('catlab.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
                    data-client-key="{{ $midtransClientKey }}"></script>
            <script>
                const payButton = document.getElementById('pay-button');
                payButton.addEventListener('click', function () {
                    window.snap.pay('{{ $transaction->midtrans_snap_token }}', {
                        onSuccess: function (result) {
                            window.location.reload();
                        },
                        onPending: function (result) {
                            window.location.reload();
                        },
                        onError: function (result) {
                            window.location.reload();
                        },
                        onClose: function () {
                            // User menutup popup tanpa bayar
                        }
                    });
                });
            </script>
        @endpush
    @endif
</x-layouts.user>
