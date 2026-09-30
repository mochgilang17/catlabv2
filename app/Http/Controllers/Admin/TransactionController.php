<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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

    public function index(Request $request): View
    {
        $query = Transaction::with(['user', 'package']);

        if ($search = $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $transactions = $query->latest()->paginate(15)->withQueryString();

        $summary = [
            'total' => Transaction::count(),
            'success' => Transaction::where('status', Transaction::STATUS_SUCCESS)->count(),
            'pending' => Transaction::where('status', Transaction::STATUS_PENDING)->count(),
            'revenue' => (float) Transaction::where('status', Transaction::STATUS_SUCCESS)->sum('amount'),
        ];

        return view('admin.transactions.index', compact('transactions', 'summary'));
    }

    public function show(Transaction $transaction): View
    {
        $transaction->load(['user', 'package']);
        return view('admin.transactions.show', compact('transaction'));
    }

    /**
     * Konfirmasi pembayaran manual (tandai berhasil + tambah kuota).
     */
    public function confirm(Transaction $transaction): RedirectResponse
    {
        try {
            $this->transactions->markAsPaid($transaction);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Transaksi dikonfirmasi. Kuota telah ditambahkan ke akun user.');
    }

    public function fail(Transaction $transaction): RedirectResponse
    {
        try {
            $this->transactions->markAsFailed($transaction, 'Ditandai gagal oleh admin.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Transaksi ditandai gagal.');
    }
}
