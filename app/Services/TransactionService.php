<?php

namespace App\Services;

use App\Models\Package;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserPackage;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Menangani pembelian paket & aktivasi kuota.
 */
class TransactionService
{
    /**
     * Metode pembayaran manual yang aktif beserta labelnya.
     *
     * @return array<string, string>
     */
    public function manualMethods(): array
    {
        $all = config('catlab.payment_methods', []);
        $methods = [];

        foreach ((array) config('catlab.manual.methods', []) as $key) {
            if (! isset($all[$key])) {
                continue;
            }

            // Setiap metode bisa dinonaktifkan dari menu Pengaturan admin.
            if (setting("manual_{$key}_enabled", '1') !== '1') {
                continue;
            }

            // Tanpa tujuan pembayaran, pelanggan tidak bisa membayar: jangan ditawarkan.
            // Setting::get (bukan helper) agar tidak kena cache statis per-proses.
            // Catatan: nilai tersimpan bisa '' (form admin disimpan kosong), jadi
            // diperiksa dengan blank(), bukan === null.
            if ($key === 'transfer_bank' && blank(Setting::get('dana_number'))) {
                continue;
            }
            if ($key === 'qris' && blank(Setting::get('qris_image'))) {
                continue;
            }

            $methods[$key] = $all[$key];
        }

        return $methods;
    }

    /**
     * Metode pembayaran yang boleh dipakai saat checkout.
     *
     * @return array<string, string>
     */
    public function availableMethods(): array
    {
        $all = config('catlab.payment_methods', []);
        $methods = [];

        // Metode online hanya ditawarkan bila gateway-nya benar-benar aktif.
        foreach ((array) config('catlab.online_methods', []) as $key) {
            if (isset($all[$key]) && (bool) config("catlab.{$key}.enabled", false)) {
                $methods[$key] = $all[$key];
            }
        }

        return $methods + $this->manualMethods();
    }

    public function isManualMethod(string $method): bool
    {
        return in_array($method, (array) config('catlab.manual.methods', []), true);
    }

    /**
     * Buat transaksi baru (status pending).
     *
     * Checkout berulang untuk paket & metode yang sama dalam masa aktif
     * mengembalikan transaksi yang sudah ada (anti double-click).
     */
    public function create(User $user, Package $package, string $paymentMethod): Transaction
    {
        if (! $package->is_active) {
            throw new RuntimeException('Paket tidak tersedia.');
        }

        if (! array_key_exists($paymentMethod, $this->availableMethods())) {
            throw new RuntimeException('Metode pembayaran tidak valid atau sedang tidak tersedia.');
        }

        $manual = $this->isManualMethod($paymentMethod);

        return DB::transaction(function () use ($user, $package, $paymentMethod, $manual) {
            // Kunci baris user: serialisasi checkout milik user yang sama.
            User::whereKey($user->id)->lockForUpdate()->first();

            $existing = Transaction::where('user_id', $user->id)
                ->where('package_id', $package->id)
                ->where('payment_method', $paymentMethod)
                ->whereIn('status', [Transaction::STATUS_PENDING, Transaction::STATUS_WAITING_VERIFICATION])
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->latest('id')
                ->first();

            if ($existing) {
                return $existing;
            }

            $uniqueCode = $manual ? $this->uniqueCodeFor((float) $package->price, $paymentMethod) : 0;

            for ($attempt = 1; ; $attempt++) {
                try {
                    return Transaction::create([
                        'invoice_number' => Transaction::generateInvoice(),
                        'user_id' => $user->id,
                        'package_id' => $package->id,
                        'package_name' => $package->name,
                        'amount' => $package->price,
                        'unique_code' => $uniqueCode,
                        'total_amount' => (float) $package->price + $uniqueCode,
                        'payment_method' => $paymentMethod,
                        'status' => Transaction::STATUS_PENDING,
                        'expires_at' => now()->addMinutes((int) setting('payment_expiry_minutes', config('catlab.payment_expiry_minutes', 1440))),
                    ]);
                } catch (QueryException $e) {
                    // Bentrok invoice (balapan antar user) — ulangi dengan nomor baru.
                    if ($attempt >= 5 || ! str_contains($e->getMessage(), 'invoice_number')) {
                        throw $e;
                    }
                }
            }
        });
    }

    /**
     * Kode unik 3 digit untuk transfer bank agar nominal tidak kembar dengan
     * pesanan aktif lain. QRIS memakai nominal asli kecuali diaktifkan config.
     */
    private function uniqueCodeFor(float $price, string $paymentMethod): int
    {
        $enabled = $paymentMethod === 'transfer_bank'
            ? setting('manual_unique_code_enabled', '1') === '1'
            : (bool) config('catlab.manual.qris_unique_code', false);

        if (! $enabled) {
            return 0;
        }

        $used = Transaction::whereIn('status', [Transaction::STATUS_PENDING, Transaction::STATUS_WAITING_VERIFICATION])
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', now())
            ->where('amount', $price)
            ->pluck('unique_code')
            ->all();

        for ($i = 0; $i < 50; $i++) {
            $code = random_int(1, 999);

            if (! in_array($code, $used, true)) {
                return $code;
            }
        }

        // Kode acak habis terpakai: ambil nomor urut pertama yang masih kosong.
        for ($code = 1; $code <= 999; $code++) {
            if (! in_array($code, $used, true)) {
                return $code;
            }
        }

        throw new RuntimeException('Tidak ada kode unik tersedia. Coba beberapa saat lagi.');
    }

    /**
     * Pelanggan mengirim bukti pembayaran → status WAITING_VERIFICATION.
     *
     * Status PAID tidak pernah diset dari sini; hanya admin yang bisa.
     */
    public function submitProof(Transaction $transaction, string $path, ?string $reference = null, ?string $note = null): Transaction
    {
        return DB::transaction(function () use ($transaction, $path, $reference, $note) {
            $trx = Transaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            $allowed = [
                Transaction::STATUS_PENDING,
                Transaction::STATUS_WAITING_VERIFICATION,
                Transaction::STATUS_REJECTED,
                Transaction::STATUS_EXPIRED,
            ];

            if (! in_array($trx->status, $allowed, true)) {
                throw new RuntimeException('Bukti pembayaran tidak dapat dikirim untuk transaksi ini (status: ' . $trx->statusLabel() . ').');
            }

            // Ganti bukti: hapus file lama agar tidak menumpuk.
            if ($trx->payment_proof_path && $trx->payment_proof_path !== $path) {
                Storage::disk('local')->delete($trx->payment_proof_path);
            }

            $from = $trx->status;

            $trx->update([
                'payment_proof_path' => $path,
                'payment_reference' => $reference,
                'payment_note' => $note,
                'status' => Transaction::STATUS_WAITING_VERIFICATION,
                'confirmed_at' => now(),
                'rejection_reason' => null,
            ]);

            $this->log($trx, $from, Transaction::STATUS_WAITING_VERIFICATION, $trx->user_id, 'Bukti pembayaran dikirim pelanggan.');

            return $trx->fresh();
        });
    }

    /**
     * Tandai transaksi berhasil & tambahkan kuota paket ke user.
     *
     * Idempotent: transaksi yang sudah success tidak diproses ulang, sehingga
     * aktivasi produk hanya terjadi sekali walau tombol diklik berulang.
     */
    public function markAsPaid(Transaction $transaction, ?int $adminId = null, ?string $reference = null): Transaction
    {
        return DB::transaction(function () use ($transaction, $adminId, $reference) {
            $trx = Transaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($trx->status === Transaction::STATUS_SUCCESS) {
                return $trx; // sudah diproses, hindari double quota
            }

            // EXPIRED/REJECTED tetap bisa disetujui admin bila dana terbukti masuk
            // (pemeriksaan manual, tanpa auto-approve).
            if (! in_array($trx->status, [
                Transaction::STATUS_PENDING,
                Transaction::STATUS_WAITING_VERIFICATION,
                Transaction::STATUS_EXPIRED,
                Transaction::STATUS_REJECTED,
            ], true)) {
                throw new RuntimeException('Transaksi ini tidak dapat dibayar (status: ' . $trx->statusLabel() . ').');
            }

            $package = Package::findOrFail($trx->package_id);

            // Lock user row sebelum menambah kuota
            $user = User::whereKey($trx->user_id)->lockForUpdate()->firstOrFail();

            // Catat paket user + kuota (tanpa batasan hari)
            UserPackage::create([
                'user_id' => $user->id,
                'package_id' => $package->id,
                'transaction_id' => $trx->id,
                'quota' => $package->quota,
                'quota_used' => 0,
                'starts_at' => now(),
                'expires_at' => $package->valid_days > 0 ? now()->addDays($package->valid_days) : null,
                'is_active' => true,
            ]);

            // Tambahkan kuota berbayar ke akun
            $user->increment('paid_quota', $package->quota);

            $from = $trx->status;

            $trx->update([
                'status' => Transaction::STATUS_SUCCESS,
                'paid_at' => now(),
                'verified_by' => $adminId,
                'verified_at' => $adminId ? now() : null,
                'payment_reference' => $reference ?: $trx->payment_reference,
            ]);

            $this->log($trx, $from, Transaction::STATUS_SUCCESS, $adminId ?? $trx->user_id, 'Pembayaran diverifikasi.');

            return $trx->fresh();
        });
    }

    /**
     * Admin menolak bukti pembayaran.
     */
    public function reject(Transaction $transaction, int $adminId, string $reason): Transaction
    {
        return DB::transaction(function () use ($transaction, $adminId, $reason) {
            $trx = Transaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($trx->status === Transaction::STATUS_SUCCESS) {
                throw new RuntimeException('Transaksi yang sudah berhasil tidak dapat ditolak.');
            }

            if (! in_array($trx->status, [Transaction::STATUS_WAITING_VERIFICATION, Transaction::STATUS_PENDING], true)) {
                throw new RuntimeException('Transaksi ini tidak dapat ditolak (status: ' . $trx->statusLabel() . ').');
            }

            $from = $trx->status;

            $trx->update([
                'status' => Transaction::STATUS_REJECTED,
                'rejection_reason' => $reason,
                'verified_by' => $adminId,
                'verified_at' => now(),
            ]);

            $this->log($trx, $from, Transaction::STATUS_REJECTED, $adminId, $reason);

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

            $from = $trx->status;

            $trx->update([
                'status' => Transaction::STATUS_FAILED,
                'notes' => $notes,
            ]);

            $this->log($trx, $from, Transaction::STATUS_FAILED, null, $notes);

            return $trx->fresh();
        });
    }

    /**
     * Kedaluwarsakan pesanan manual yang melewati batas waktu.
     * Hanya menyentuh status pending — bukti yang sudah dikirim tetap menunggu admin.
     */
    public function expireOverdue(): int
    {
        $expired = 0;

        Transaction::where('status', Transaction::STATUS_PENDING)
            ->whereIn('payment_method', (array) config('catlab.manual.methods', []))
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->each(function (Transaction $trx) use (&$expired) {
                DB::transaction(function () use ($trx, &$expired) {
                    $fresh = Transaction::whereKey($trx->id)->lockForUpdate()->first();

                    if (! $fresh || $fresh->status !== Transaction::STATUS_PENDING) {
                        return;
                    }

                    $fresh->update(['status' => Transaction::STATUS_EXPIRED]);
                    $this->log($fresh, Transaction::STATUS_PENDING, Transaction::STATUS_EXPIRED, null, 'Batas waktu pembayaran habis.');
                    $expired++;
                });
            });

        return $expired;
    }

    private function log(Transaction $trx, ?string $from, string $to, ?int $actorId, ?string $note): void
    {
        $trx->statusLogs()->create([
            'from_status' => $from,
            'to_status' => $to,
            'actor_id' => $actorId,
            'note' => $note,
            'created_at' => now(),
        ]);
    }
}
