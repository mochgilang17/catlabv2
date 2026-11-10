<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Verifikasi pembayaran manual (QRIS statis & transfer bank).
 */
class PaymentVerificationController extends Controller
{
    public function __construct(private readonly TransactionService $transactions)
    {
    }

    public function index(Request $request): View
    {
        $methods = $this->transactions->manualMethods() ?: config('catlab.manual.methods', []);

        $query = Transaction::with('user')
            ->whereIn('payment_method', (array) config('catlab.manual.methods', []));

        if ($search = $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('method')) {
            $query->where('payment_method', $request->input('method'));
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->input('to'));
        }

        $transactions = $query->latest()->paginate(15)->withQueryString();

        $summary = [
            'waiting' => Transaction::whereIn('payment_method', (array) config('catlab.manual.methods', []))
                ->where('status', Transaction::STATUS_WAITING_VERIFICATION)->count(),
            'pending' => Transaction::whereIn('payment_method', (array) config('catlab.manual.methods', []))
                ->where('status', Transaction::STATUS_PENDING)->count(),
            'paid' => Transaction::whereIn('payment_method', (array) config('catlab.manual.methods', []))
                ->where('status', Transaction::STATUS_SUCCESS)->count(),
        ];

        return view('admin.payments.index', compact('transactions', 'summary', 'methods'));
    }

    public function show(Transaction $transaction): View
    {
        abort_unless($transaction->isManual(), 404);

        $transaction->load(['user', 'package', 'verifier', 'statusLogs.actor']);

        return view('admin.payments.show', compact('transaction'));
    }

    /**
     * Sajikan bukti pembayaran dari storage privat (khusus admin).
     */
    public function proof(Transaction $transaction): BinaryFileResponse
    {
        abort_unless($transaction->isManual() && $transaction->payment_proof_path, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($transaction->payment_proof_path), 404);

        return response()->file($disk->path($transaction->payment_proof_path), [
            'Content-Type' => $disk->mimeType($transaction->payment_proof_path) ?: 'application/octet-stream',
            'Cache-Control' => 'private, max-age=0, no-store',
        ]);
    }

    /**
     * Setujui pembayaran: status PAID + aktivasi kuota (sekali saja).
     */
    public function approve(Request $request, Transaction $transaction): RedirectResponse
    {
        if (! $transaction->isManual()) {
            return back()->with('error', 'Transaksi ini bukan pembayaran manual.');
        }

        try {
            $this->transactions->markAsPaid($transaction, $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pembayaran {$transaction->invoice_number} disetujui. Kuota user sudah ditambahkan.");
    }

    /**
     * Tolak bukti pembayaran (alasan wajib).
     */
    public function reject(Request $request, Transaction $transaction): RedirectResponse
    {
        if (! $transaction->isManual()) {
            return back()->with('error', 'Transaksi ini bukan pembayaran manual.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Alasan penolakan wajib diisi.',
            'reason.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        try {
            $this->transactions->reject($transaction, $request->user()->id, $validated['reason']);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pembayaran {$transaction->invoice_number} ditolak. Pelanggan dapat mengirim bukti baru.");
    }
}
