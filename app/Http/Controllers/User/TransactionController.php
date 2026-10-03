<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class TransactionController extends Controller
{
    public function __construct(private readonly TransactionService $transactions)
    {
    }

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

        return view('user.transactions.create', compact('package', 'paymentMethods'));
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
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('user.transactions.show', $transaction);
    }

    /**
     * Detail transaksi + halaman pembayaran (simulasi).
     */
    public function show(Request $request, Transaction $transaction): View
    {
        $this->authorize('view', $transaction);

        return view('user.transactions.show', [
            'transaction' => $transaction,
            'paymentMethods' => config('catlab.payment_methods', []),
        ]);
    }

    /**
     * Simulasi pembayaran berhasil (dev/manual). Produksi: ganti dengan callback gateway.
     */
    public function pay(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('view', $transaction);

        try {
            $this->transactions->markAsPaid($transaction);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('user.transactions.show', $transaction)
            ->with('success', 'Pembayaran berhasil. Kuota tes telah ditambahkan ke akun Anda.');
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
