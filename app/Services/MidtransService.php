<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use RuntimeException;

/**
 * Integrasi Midtrans Snap.
 *
 * Saat ini disabled. Untuk mengaktifkan:
 *   1. Install package: composer require midtrans/midtrans-php
 *   2. Set MIDTRANS_ENABLED=true di .env
 *   3. Isi MIDTRANS_SERVER_KEY, MIDTRANS_CLIENT_KEY
 *   4. Set MIDTRANS_IS_PRODUCTION=true untuk produksi
 *   5. Hapus comment pada blok kode di method getSnapToken() dan handleNotification()
 */
class MidtransService
{
    public function __construct()
    {
        if ($this->isEnabled()) {
            // \Midtrans\Config::$serverKey     = config('catlab.midtrans.server_key');
            // \Midtrans\Config::$clientKey     = config('catlab.midtrans.client_key');
            // \Midtrans\Config::$isProduction  = config('catlab.midtrans.is_production');
            // \Midtrans\Config::$isSanitized   = config('catlab.midtrans.is_sanitized');
            // \Midtrans\Config::$is3ds         = config('catlab.midtrans.is_3ds');
        }
    }

    public function isEnabled(): bool
    {
        return (bool) config('catlab.midtrans.enabled');
    }

    public function clientKey(): string
    {
        return (string) config('catlab.midtrans.client_key');
    }

    /**
     * Minta Snap Token dari Midtrans.
     * Kembalikan snap token (string) yang dipakai frontend untuk membuka Snap popup.
     */
    public function getSnapToken(Transaction $transaction, User $user): string
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('Payment gateway belum aktif. Silakan coba lagi nanti.');
        }

        // Aktifkan setelah package midtrans/midtrans-php terinstall:
        // $params = [
        //     'transaction_details' => [
        //         'order_id'     => $transaction->invoice_number,
        //         'gross_amount' => (int) $transaction->amount,
        //     ],
        //     'customer_details' => [
        //         'first_name' => $user->name,
        //         'email'      => $user->email,
        //     ],
        //     'item_details' => [[
        //         'id'       => $transaction->package_id,
        //         'price'    => (int) $transaction->amount,
        //         'quantity' => 1,
        //         'name'     => $transaction->package_name,
        //     ]],
        //     'expiry' => [
        //         'duration' => (int) setting('payment_expiry_minutes', config('catlab.payment_expiry_minutes', 1440)),
        //         'unit'     => 'minute',
        //     ],
        // ];
        // return \Midtrans\Snap::getSnapToken($params);

        throw new RuntimeException('Payment gateway belum aktif. Silakan coba lagi nanti.');
    }

    /**
     * Verifikasi & proses notifikasi dari server Midtrans.
     * Kembalikan status transaksi: 'success' | 'pending' | 'failed' | 'expired'
     *
     * @param  array<string, mixed>  $payload  — isi request body dari Midtrans notification
     */
    public function handleNotification(array $payload): string
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('Payment gateway belum aktif.');
        }

        // Aktifkan setelah package terinstall:
        // $notification = new \Midtrans\Notification();
        // $transactionStatus = $notification->transaction_status;
        // $fraudStatus       = $notification->fraud_status;
        //
        // if ($transactionStatus === 'capture' && $fraudStatus === 'accept') {
        //     return 'success';
        // } elseif ($transactionStatus === 'settlement') {
        //     return 'success';
        // } elseif (in_array($transactionStatus, ['deny', 'cancel', 'failure'])) {
        //     return 'failed';
        // } elseif ($transactionStatus === 'expire') {
        //     return 'expired';
        // }
        // return 'pending';

        throw new RuntimeException('Payment gateway belum aktif.');
    }
}
