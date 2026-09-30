<?php

namespace App\Services;

use App\Models\Package;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserPackage;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Menangani pembelian paket & aktivasi kuota.
 */
class TransactionService
{
    /**
     * Buat transaksi baru (status pending).
     */
    public function create(User $user, Package $package, string $paymentMethod): Transaction
    {
        if (! $package->is_active) {
            throw new RuntimeException('Paket tidak tersedia.');
        }

        if (! array_key_exists($paymentMethod, config('catlab.payment_methods', []))) {
            throw new RuntimeException('Metode pembayaran tidak valid.');
        }

        return Transaction::create([
            'invoice_number' => Transaction::generateInvoice(),
            'user_id' => $user->id,
            'package_id' => $package->id,
            'package_name' => $package->name,
            'amount' => $package->price,
            'payment_method' => $paymentMethod,
            'status' => Transaction::STATUS_PENDING,
            'expires_at' => now()->addMinutes((int) setting('payment_expiry_minutes', config('catlab.payment_expiry_minutes', 1440))),
        ]);
    }

    /**
     * Tandai transaksi berhasil & tambahkan kuota paket ke user.
     *
     * Idempotent: transaksi yang sudah success tidak diproses ulang.
     */
    public function markAsPaid(Transaction $transaction): Transaction
    {
        return DB::transaction(function () use ($transaction) {
            $trx = Transaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($trx->status === Transaction::STATUS_SUCCESS) {
                return $trx; // sudah diproses, hindari double quota
            }

            if ($trx->status !== Transaction::STATUS_PENDING) {
                throw new RuntimeException('Transaksi ini tidak dapat dibayar (status: ' . $trx->status . ').');
            }

            $package = Package::findOrFail($trx->package_id);

            // Lock user row sebelum menambah kuota
            $user = User::whereKey($trx->user_id)->lockForUpdate()->firstOrFail();

            $expiresAt = $package->valid_days > 0
                ? now()->addDays($package->valid_days)
                : null;

            // Catat paket user + kuota
            UserPackage::create([
                'user_id' => $user->id,
                'package_id' => $package->id,
                'transaction_id' => $trx->id,
                'quota' => $package->quota,
                'quota_used' => 0,
                'starts_at' => now(),
                'expires_at' => $expiresAt,
                'is_active' => true,
            ]);

            // Tambahkan kuota berbayar ke akun
            $user->increment('paid_quota', $package->quota);

            $trx->update([
                'status' => Transaction::STATUS_SUCCESS,
                'paid_at' => now(),
            ]);

            return $trx->fresh();
        });
    }

    /**
     * Tandai transaksi gagal.
     */
    public function markAsFailed(Transaction $transaction, ?string $notes = null): Transaction
    {
        return DB::transaction(function () use ($transaction, $notes) {
            $trx = Transaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($trx->status === Transaction::STATUS_SUCCESS) {
                throw new RuntimeException('Transaksi yang sudah berhasil tidak dapat digagalkan.');
            }

            $trx->update([
                'status' => Transaction::STATUS_FAILED,
                'notes' => $notes,
            ]);

            return $trx->fresh();
        });
    }
}
