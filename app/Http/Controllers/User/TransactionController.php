<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Transaction;
use App\Services\MidtransService;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactions,
        private readonly MidtransService $midtrans,
    ) {}

    /**
     * Riwayat pembelian user.
     */
    public function index(Request $request): View
    {
        $transactions = $request->user()->transactions()
            ->latest()
            ->paginate(10);

        $activePackages = $request->user()->userPackages()
            ->with('package')
            ->where('is_active', true)
            ->latest()
            ->get();

        return view('user.transactions.index', compact('transactions', 'activePackages'));
    }

    /**
     * Halaman checkout paket.
     */
    public function create(Package $package): View|RedirectResponse
    {
        if (! $package->is_active) {
            return redirect()->route('user.packages.index')->with('error', 'Paket tidak tersedia.');
        }

        $paymentMethods = $this->transactions->availableMethods();
        $midtransEnabled = $this->midtrans->isEnabled();
        $manualMethods = $this->transactions->manualMethods();

        return view('user.transactions.create', compact('package', 'paymentMethods', 'midtransEnabled', 'manualMethods'));
    }

    /**
     * Simpan transaksi (status pending).
     */
    public function store(Request $request, Package $package): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'string'],
        ]);

        try {
            $transaction = $this->transactions->create($request->user(), $package, $validated['payment_method']);

            if ($this->midtrans->isEnabled()
                && $transaction->payment_method === 'midtrans'
                && ! $transaction->midtrans_snap_token) {
                $snapToken = $this->midtrans->getSnapToken($transaction, $request->user());

                $transaction->update([
                    'midtrans_order_id' => $transaction->invoice_number,
                    'midtrans_snap_token' => $snapToken,
                ]);
            }
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('user.transactions.show', $transaction);
    }

    /**
     * Detail transaksi + halaman pembayaran.
     */
    public function show(Request $request, Transaction $transaction): View
    {
        $this->authorize('view', $transaction);

        // Pesanan manual yang lewat batas waktu → EXPIRED saat dibuka.
        if ($transaction->isManual() && $transaction->isPending() && $transaction->isOverdue()) {
            $this->transactions->expireOverdue();
            $transaction->refresh();
        }

        return view('user.transactions.show', [
            'transaction' => $transaction,
            'paymentMethods' => $this->transactions->availableMethods(),
            'midtransEnabled' => $this->midtrans->isEnabled(),
            'midtransClientKey' => $this->midtrans->clientKey(),
            'manualMethods' => $this->transactions->manualMethods(),
        ]);
    }

    /**
     * Upload bukti transfer / screenshot QRIS.
     *
     * Status hanya berubah ke WAITING_VERIFICATION — bukan PAID.
     */
    public function uploadProof(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('view', $transaction);

        if (! $transaction->isManual()) {
            return back()->with('error', 'Transaksi ini tidak memakai pembayaran manual.');
        }

        $validated = $request->validate([
            'proof' => ['required', 'file', 'max:5120', 'mimetypes:image/jpeg,image/png,image/webp'],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'proof.mimetypes' => 'Bukti pembayaran harus berupa gambar JPG, PNG, atau WebP.',
            'proof.max' => 'Ukuran bukti pembayaran maksimal 5 MB.',
        ]);

        try {
            // Disimpan di disk privat (storage/app/private), bukan public.
            $path = $request->file('proof')->store("payment-proofs/{$transaction->id}", 'local');

            $this->transactions->submitProof(
                $transaction,
                $path,
                $validated['reference'] ?? null,
                $validated['note'] ?? null,
            );
        } catch (RuntimeException $e) {
            Storage::disk('local')->delete($path ?? '');

            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('user.transactions.show', $transaction)
            ->with('success', 'Bukti pembayaran terkirim. Pembayaran sedang diperiksa admin.');
    }

    /**
     * Tampilkan file bukti pembayaran (hanya pemilik pesanan & admin).
     */
    public function proof(Transaction $transaction): Response
    {
        $this->authorize('view', $transaction);

        abort_unless($transaction->payment_proof_path && Storage::disk('local')->exists($transaction->payment_proof_path), 404);

        return Storage::disk('local')->response($transaction->payment_proof_path);
    }

    /**
     * Status ringkas untuk polling halaman pembayaran.
     */
    public function status(Transaction $transaction): JsonResponse
    {
        $this->authorize('view', $transaction);

        return response()->json([
            'status' => $transaction->status,
            'label' => $transaction->statusLabel(),
        ]);
    }

    /**
     * Simulasi pembayaran berhasil (hanya aktif bila CATLAB_PAYMENT_SIMULATION=true).
     *
     * Default mati. Endpoint ini menandai transaksi lunas TANPA uang masuk,
     * jadi tidak boleh tersedia di produksi. Pembayaran manual tetap hanya
     * boleh diverifikasi admin.
     */
    public function pay(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('view', $transaction);

        if (! config('catlab.payment_simulation')) {
            abort(404);
        }

        if ($this->midtrans->isEnabled() && in_array($transaction->payment_method, (array) config('catlab.online_methods', []), true)) {
            return back()->with('error', 'Gunakan tombol Bayar via Midtrans untuk pembayaran.');
        }

        // Pembayaran manual hanya boleh diverifikasi admin.
        if ($transaction->isManual()) {
            return back()->with('error', 'Pembayaran manual diverifikasi admin. Kirim bukti pembayaran terlebih dahulu.');
        }

        // Metode yang tidak dikenal tidak boleh dilunasi lewat simulasi.
        if (! array_key_exists($transaction->payment_method, (array) config('catlab.payment_methods', []))) {
            return back()->with('error', 'Metode pembayaran transaksi ini tidak valid.');
        }

        try {
            $this->transactions->markAsPaid($transaction, null, 'Simulasi pembayaran (CATLAB_PAYMENT_SIMULATION=true).');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('user.transactions.show', $transaction)
            ->with('success', 'Pembayaran berhasil. Kuota tes telah ditambahkan ke akun Anda.');
    }

    /**
     * Webhook / notification handler dari Midtrans.
     * URL: POST /webhook/midtrans (tanpa auth, tanpa CSRF).
     */
    public function webhook(Request $request): Response
    {
        if (! $this->midtrans->isEnabled()) {
            return response('Payment gateway tidak aktif.', 503);
        }

        $payload = $request->all();
        $orderId = $payload['order_id'] ?? null;

        if (! $orderId) {
            return response('order_id tidak ditemukan.', 400);
        }

        $transaction = Transaction::where('midtrans_order_id', $orderId)->first();

        if (! $transaction) {
            return response('Transaksi tidak ditemukan.', 404);
        }

        try {
            $status = $this->midtrans->handleNotification($payload);

            $transaction->update([
                'midtrans_payment_type' => $payload['payment_type'] ?? null,
                'midtrans_response' => $payload,
            ]);

            if ($status === 'success') {
                $this->transactions->markAsPaid($transaction);
            } elseif (in_array($status, ['failed', 'expired'])) {
                $this->transactions->markAsFailed($transaction, "Midtrans: $status");
            }
        } catch (RuntimeException $e) {
            return response('Error: '.$e->getMessage(), 500);
        }

        return response('OK', 200);
    }

    /**
     * Batalkan transaksi pending.
     */
    public function cancel(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('view', $transaction);

        if (! $transaction->isPending()) {
            return back()->with('error', 'Transaksi ini tidak dapat dibatalkan.');
        }

        try {
            $this->transactions->markAsFailed($transaction, 'Dibatalkan oleh pengguna.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('user.transactions.index')->with('success', 'Transaksi dibatalkan.');
    }
}
