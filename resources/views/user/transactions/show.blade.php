@php
    $manual = $transaction->isManual();
    $methodLabel = config('catlab.payment_methods.' . $transaction->payment_method, $transaction->payment_method);

    $qrisImage = setting('qris_image');
    $qrisHolder = (string) setting('qris_holder', 'CATLAB');
    $danaNumber = (string) setting('dana_number', '');
    $danaHolder = (string) setting('dana_holder', 'CATLAB');
    $total = $transaction->totalPayable();

    $canPay = $manual && in_array($transaction->status, ['pending', 'waiting_verification', 'rejected', 'expired'], true);
    $isWaiting = $transaction->isWaitingVerification();
    $isExpired = $transaction->status === \App\Models\Transaction::STATUS_EXPIRED;
    $isRejected = $transaction->status === \App\Models\Transaction::STATUS_REJECTED;
    $isPaid = $transaction->status === \App\Models\Transaction::STATUS_SUCCESS;
@endphp

<x-layouts.user title="Detail Pembelian">
    <div class="mx-auto max-w-2xl space-y-6">
        <div>
            <a href="{{ route('user.transactions.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#1e3c72] hover:underline">
                <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Riwayat
            </a>
        </div>

        @if(session('success'))
            <x-alert type="success">{{ session('success') }}</x-alert>
        @endif
        @if(session('error'))
            <x-alert type="error">{{ session('error') }}</x-alert>
        @endif
        @if($errors->any())
            <x-alert type="error">{{ $errors->first() }}</x-alert>
        @endif

        {{-- Ringkasan pesanan --}}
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
                    <dd class="font-semibold text-slate-800">{{ $methodLabel }}</dd>
                </div>
                <div class="flex justify-between py-4 text-sm">
                    <dt class="text-slate-500">Harga Paket</dt>
                    <dd class="text-slate-800">{{ rupiah($transaction->amount) }}</dd>
                </div>
                @if((int) $transaction->unique_code > 0)
                    <div class="flex justify-between py-4 text-sm">
                        <dt class="text-slate-500">Kode Unik</dt>
                        <dd class="font-mono font-semibold text-slate-800">+{{ $transaction->unique_code }}</dd>
                    </div>
                @endif
                <div class="flex justify-between py-4 text-sm">
                    <dt class="font-semibold text-slate-700">Total Pembayaran</dt>
                    <dd class="text-lg font-extrabold text-[#1e3c72]">{{ rupiah($total) }}</dd>
                </div>
                <div class="flex justify-between py-4 text-sm">
                    <dt class="text-slate-500">Dibuat</dt>
                    <dd class="text-slate-700">{{ $transaction->created_at->translatedFormat('d F Y, H:i') }}</dd>
                </div>
                @if($transaction->expires_at && !$isPaid)
                    <div class="flex justify-between py-4 text-sm">
                        <dt class="text-slate-500">Batas Pembayaran</dt>
                        <dd class="text-slate-700">{{ $transaction->expires_at->translatedFormat('d F Y, H:i') }}</dd>
                    </div>
                @endif
                @if($transaction->confirmed_at)
                    <div class="flex justify-between py-4 text-sm">
                        <dt class="text-slate-500">Konfirmasi Dikirim</dt>
                        <dd class="text-slate-700">{{ $transaction->confirmed_at->translatedFormat('d F Y, H:i') }}</dd>
                    </div>
                @endif
                @if($transaction->paid_at)
                    <div class="flex justify-between py-4 text-sm">
                        <dt class="text-slate-500">Diverifikasi</dt>
                        <dd class="text-slate-700">{{ $transaction->paid_at->translatedFormat('d F Y, H:i') }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        {{-- Notifikasi status --}}
        @if($isRejected)
            <div class="rounded-2xl border border-red-200 bg-red-50 px-5 py-4">
                <p class="text-sm font-semibold text-red-800">Bukti pembayaran ditolak admin</p>
                <p class="mt-1 text-sm text-red-700">{{ $transaction->rejection_reason ?: 'Silakan hubungi admin untuk detailnya.' }}</p>
                <p class="mt-2 text-xs text-red-600">Kirim ulang bukti pembayaran yang benar di form bawah ini.</p>
            </div>
        @elseif($isExpired)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4">
                <p class="text-sm font-semibold text-amber-800">Batas waktu pembayaran habis</p>
                <p class="mt-1 text-sm text-amber-700">
                    Bila kamu sudah membayar sebelum batas waktu, unggah bukti pembayaran di bawah.
                    Admin akan memeriksa mutasi secara manual — pembayaran tidak otomatis disetujui.
                </p>
            </div>
        @elseif($isWaiting)
            <div class="rounded-2xl border border-blue-200 bg-blue-50 px-5 py-4">
                <p class="text-sm font-semibold text-blue-900">Pembayaran sedang diperiksa admin</p>
                <p class="mt-1 text-sm text-blue-700">
                    Bukti pembayaranmu sudah kami terima. Verifikasi biasanya selesai dalam beberapa jam pada jam kerja.
                </p>
            </div>
        @elseif($isPaid)
            <div class="rounded-2xl border border-green-200 bg-green-50 px-5 py-4">
                <p class="text-sm font-semibold text-green-800">Pembayaran berhasil diverifikasi</p>
                <p class="mt-1 text-sm text-green-700">Kuota tes paket ini sudah ditambahkan ke akunmu.</p>
            </div>
        @endif

        {{-- Instruksi pembayaran manual --}}
        @if($manual && !$isPaid)
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="mb-4 font-bold text-[#1e3c72]">Instruksi Pembayaran</h3>

                @if($transaction->payment_method === 'qris')
                    @if($qrisImage)
                        <div class="mb-4 flex flex-col items-center rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <img src="{{ public_url($qrisImage) }}" alt="QRIS CATLAB" class="h-64 w-64 object-contain">
                            <p class="mt-2 text-xs text-slate-500">Merchant: <strong>{{ $qrisHolder }}</strong></p>
                            <p class="mt-1 text-xs text-slate-500">Scan dengan aplikasi DANA / mobile banking apa pun.</p>
                        </div>
                    @else
                        <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            Gambar QRIS belum diunggah admin. Hubungi admin via WhatsApp untuk melanjutkan.
                        </div>
                    @endif
                    <ol class="mb-4 list-decimal space-y-1 pl-5 text-sm text-slate-600">
                        <li>Buka aplikasi DANA / mobile banking, pilih menu Scan QRIS.</li>
                        <li>Scan QRIS di atas, masukkan nominal <strong>{{ rupiah($total) }}</strong> (harus tepat).</li>
                        <li>Simpan bukti pembayaran, lalu unggah di form bukti pembayaran.</li>
                    </ol>
                @else
                    <dl class="mb-4 space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Rekening Tujuan</dt>
                            <dd class="flex items-center gap-2">
                                <span class="font-mono font-bold text-slate-800">{{ $danaNumber ?: '—' }}</span>
                                @if($danaNumber)
                                    <button type="button" class="rounded border border-slate-300 bg-white px-2 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-100"
                                            data-copy="{{ $danaNumber }}">Salin</button>
                                @endif
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Atas Nama</dt>
                            <dd class="font-semibold text-slate-800">{{ $danaHolder }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-t border-slate-200 pt-2">
                            <dt class="text-slate-500">Nominal Transfer</dt>
                            <dd class="flex items-center gap-2">
                                <span class="text-lg font-extrabold text-[#1e3c72]">{{ rupiah($total) }}</span>
                                <button type="button" class="rounded border border-slate-300 bg-white px-2 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-100"
                                        data-copy="{{ (int) $total }}">Salin</button>
                            </dd>
                        </div>
                    </dl>
                    <ol class="mb-4 list-decimal space-y-1 pl-5 text-sm text-slate-600">
                        <li>Transfer ke rekening <strong>{{ $danaNumber ?: '—' }}</strong> lewat mobile banking, ATM, atau teller.</li>
                        <li>Transfer <strong>tepat {{ rupiah($total) }}</strong>@if($transaction->unique_code > 0) — sudah termasuk 3 digit kode unik.@endif Nominal berbeda membuat verifikasi lebih lambat.</li>
                        <li>Simpan bukti transfer, lalu unggah di form bukti pembayaran.</li>
                    </ol>
                @endif

                @if($transaction->expires_at && !$isExpired)
                    <p class="text-xs text-slate-500">
                        Selesaikan pembayaran sebelum
                        <strong>{{ $transaction->expires_at->translatedFormat('d F Y, H:i') }}</strong>.
                    </p>
                @endif
            </div>
        @endif

        {{-- Form bukti pembayaran --}}
        @if($canPay)
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="mb-1 font-bold text-[#1e3c72]">{{ $isWaiting ? 'Ganti Bukti Pembayaran' : 'Kirim Bukti Pembayaran' }}</h3>
                <p class="mb-4 text-sm text-slate-500">
                    Format JPG, PNG, atau WebP. Maksimal 5 MB. Pembayaran tetap menunggu verifikasi admin.
                </p>

                @if($isWaiting && $transaction->payment_proof_path)
                    <p class="mb-4 text-sm">
                        <a href="{{ route('user.transactions.proof', $transaction) }}" target="_blank" rel="noopener"
                           class="font-semibold text-[#1e3c72] hover:underline">Lihat bukti yang sudah dikirim</a>
                    </p>
                @endif

                <form method="POST" action="{{ route('user.transactions.proof.upload', $transaction) }}" enctype="multipart/form-data"
                      class="space-y-4" x-data="{ sending: false }" @submit="sending = true">
                    @csrf

                    <div>
                        <label for="proof" class="mb-1 block text-sm font-semibold text-slate-700">File Bukti</label>
                        <input id="proof" type="file" name="proof" required accept="image/jpeg,image/png,image/webp"
                               class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm file:mr-3 file:rounded file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-slate-700">
                        @error('proof') <p class="form-error mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="reference" class="mb-1 block text-sm font-semibold text-slate-700">Nomor Referensi <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input id="reference" type="text" name="reference" maxlength="100" value="{{ old('reference', $transaction->payment_reference) }}"
                               class="form-input" placeholder="Nomor referensi / ID transaksi dari bank">
                        @error('reference') <p class="form-error mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="note" class="mb-1 block text-sm font-semibold text-slate-700">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
                        <textarea id="note" name="note" rows="2" maxlength="500" class="form-textarea"
                                  placeholder="Mis. transfer dari rekening atas nama berbeda">{{ old('note', $transaction->payment_note) }}</textarea>
                        @error('note') <p class="form-error mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" x-bind:disabled="sending"
                                class="rounded-lg px-6 py-2.5 text-sm font-bold text-white shadow-sm transition-all hover:-translate-y-0.5 disabled:opacity-60"
                                style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
                            <span x-show="!sending">{{ $isWaiting ? 'Kirim Ulang Bukti' : 'Kirim Bukti Pembayaran' }}</span>
                            <span x-show="sending" x-cloak>Mengunggah...</span>
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Aksi pembatalan / WhatsApp --}}
        @if(!$isPaid && !$isWaiting)
            @php
                $waNumber = preg_replace('/\D/', '', setting('whatsapp_number', setting('contact_phone', '')));
                if ($waNumber && str_starts_with($waNumber, '0')) {
                    $waNumber = '62' . substr($waNumber, 1);
                }
                $waMessage = urlencode("Halo admin, saya ingin konfirmasi pembayaran paket CATLAB:\n\nInvoice: {$transaction->invoice_number}\nPaket: {$transaction->package_name}\nNominal: " . rupiah($total));
            @endphp
            <div class="flex flex-wrap items-center justify-between gap-3">
                @if($transaction->isPending())
                    <form method="POST" action="{{ route('user.transactions.cancel', $transaction) }}"
                          onsubmit="return confirm('Batalkan pesanan ini?')">
                        @csrf
                        <button type="submit" class="rounded-lg bg-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-300">Batalkan Pesanan</button>
                    </form>
                @else
                    <span></span>
                @endif

                @if($waNumber)
                    <a href="https://wa.me/{{ $waNumber }}?text={{ $waMessage }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-bold text-white shadow-sm transition-all hover:-translate-y-0.5"
                       style="background: #25D366;">
                        Konfirmasi via WhatsApp
                    </a>
                @endif
            </div>
        @endif

        {{-- Midtrans (bila aktif) --}}
        @if($transaction->isPending() && $midtransEnabled && $transaction->midtrans_snap_token)
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <p class="text-sm font-semibold text-blue-900">Pembayaran Online via Midtrans</p>
                <p class="mt-1 text-xs text-blue-700">Klik tombol <strong>Bayar Sekarang</strong> untuk menyelesaikan transaksi via Midtrans Snap.</p>
                <div class="mt-4 flex justify-end">
                    <button type="button" id="pay-button"
                            class="rounded-lg px-6 py-2.5 text-sm font-bold text-white shadow-sm transition-all hover:-translate-y-0.5"
                            style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
                        Bayar Sekarang
                    </button>
                </div>
            </div>
        @endif
    </div>

    @push('scripts')
        <script>
            document.querySelectorAll('[data-copy]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const text = btn.dataset.copy;
                    const done = () => {
                        const original = btn.textContent;
                        btn.textContent = 'Tersalin';
                        setTimeout(() => btn.textContent = original, 1500);
                    };
                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(text).then(done);
                    } else {
                        const el = document.createElement('textarea');
                        el.value = text;
                        document.body.appendChild(el);
                        el.select();
                        document.execCommand('copy');
                        el.remove();
                        done();
                    }
                });
            });

            @if(in_array($transaction->status, ['pending', 'waiting_verification'], true))
            // Polling sederhana: muat ulang bila status berubah (mis. admin menyetujui).
            (function () {
                const current = @json($transaction->status);
                setInterval(function () {
                    fetch(@json(route('user.transactions.status', $transaction)), { headers: { 'Accept': 'application/json' } })
                        .then(r => r.ok ? r.json() : null)
                        .then(data => { if (data && data.status !== current) window.location.reload(); })
                        .catch(() => {});
                }, 15000);
            })();
            @endif
        </script>

        @if($midtransEnabled && $transaction->midtrans_snap_token)
            <script src="{{ config('catlab.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
                    data-client-key="{{ $midtransClientKey }}"></script>
            <script>
                const payButton = document.getElementById('pay-button');
                if (payButton) {
                    payButton.addEventListener('click', function () {
                        window.snap.pay(@json($transaction->midtrans_snap_token), {
                            onSuccess: () => window.location.reload(),
                            onPending: () => window.location.reload(),
                            onError: () => window.location.reload(),
                        });
                    });
                }
            </script>
        @endif
    @endpush
</x-layouts.user>
