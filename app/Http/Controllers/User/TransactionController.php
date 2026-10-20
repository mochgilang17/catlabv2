<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Transaction;
use App\Services\MidtransService;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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

        $paymentMethods = config('catlab.payment_methods', []);
        $midtransEnabled = $this->midtrans->isEnabled();

        return view('user.transactions.create', compact('package', 'paymentMethods', 'midtransEnabled'));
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

            if ($this->midtrans->isEnabled()) {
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

        return view('user.transactions.show', [
            'transaction' => $transaction,
            'paymentMethods' => config('catlab.payment_methods', []),
            'midtransEnabled' => $this->midtrans->isEnabled(),
            'midtransClientKey' => $this->midtrans->clientKey(),
        ]);
    }

    /**
     * Simulasi pembayaran berhasil (hanya aktif saat Midtrans disabled).
     * Saat Midtrans aktif, pembayaran diproses lewat Snap popup + webhook.
     */
    public function pay(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('view', $transaction);

        if ($this->midtrans->isEnabled()) {
            return back()->with('error', 'Gunakan tombol Bayar via Midtrans untuk pembayaran.');
        }

        try {
            $this->transactions->markAsPaid($transaction);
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
