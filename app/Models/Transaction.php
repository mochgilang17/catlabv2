<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    use HasFactory;

    /*
    | Status kanonik (spesifikasi pembayaran manual):
    |   pending              = PENDING_PAYMENT
    |   waiting_verification = WAITING_VERIFICATION
    |   success              = PAID
    |   rejected             = REJECTED
    |   expired              = EXPIRED
    |   failed               = gagal/batal
    */
    public const STATUS_PENDING = 'pending';
    public const STATUS_WAITING_VERIFICATION = 'waiting_verification';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_FAILED = 'failed';
    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'invoice_number',
        'user_id',
        'package_id',
        'package_name',
        'amount',
        'unique_code',
        'total_amount',
        'payment_method',
        'payment_proof_path',
        'payment_reference',
        'payment_note',
        'midtrans_order_id',
        'midtrans_snap_token',
        'midtrans_payment_type',
        'midtrans_response',
        'status',
        'paid_at',
        'confirmed_at',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'expires_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'unique_code' => 'integer',
            'total_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'verified_at' => 'datetime',
            'expires_at' => 'datetime',
            'midtrans_response' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(TransactionStatusLog::class)->latest('id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isWaitingVerification(): bool
    {
        return $this->status === self::STATUS_WAITING_VERIFICATION;
    }

    /**
     * Metode pembayaran manual (tanpa payment gateway).
     */
    public function isManual(): bool
    {
        return in_array($this->payment_method, (array) config('catlab.manual.methods', []), true);
    }

    /**
     * Nominal yang harus dibayar (harga + kode unik).
     */
    public function totalPayable(): float
    {
        return (float) ($this->total_amount ?: $this->amount);
    }

    public function isOverdue(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Invoice berurutan per hari: INV-20261110-0001.
     * Keunikan dijaga unique index; service mengulang bila bentrok.
     */
    public static function generateInvoice(): string
    {
        $prefix = 'INV-' . now()->format('Ymd') . '-';
        $last = static::where('invoice_number', 'like', $prefix . '%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Menunggu Pembayaran',
            self::STATUS_WAITING_VERIFICATION => 'Menunggu Verifikasi',
            self::STATUS_SUCCESS => 'Berhasil',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_FAILED => 'Gagal',
            self::STATUS_EXPIRED => 'Kedaluwarsa',
            default => ucfirst($this->status),
        };
    }
}
