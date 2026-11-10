<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_USER = 'user';

    protected $fillable = [
        'name',
        'email',
        'google_id',
        'avatar',
        'phone',
        'password',
        'role',
        'free_quota',
        'free_quota_used',
        'paid_quota',
        'paid_quota_used',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'free_quota' => 'integer',
            'free_quota_used' => 'integer',
            'paid_quota' => 'integer',
            'paid_quota_used' => 'integer',
        ];
    }

    /* ----------------------------------------------------------------
     | Roles
     ---------------------------------------------------------------- */

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isUser(): bool
    {
        return $this->role === self::ROLE_USER;
    }

    /* ----------------------------------------------------------------
     | Kuota helpers
     ---------------------------------------------------------------- */

    public function freeQuotaLeft(): int
    {
        return max(0, $this->free_quota - $this->free_quota_used);
    }

    public function paidQuotaLeft(): int
    {
        return max(0, $this->paid_quota - $this->paid_quota_used);
    }

    public function totalQuotaLeft(): int
    {
        return $this->freeQuotaLeft() + $this->paidQuotaLeft();
    }

    public function hasQuota(): bool
    {
        return $this->totalQuotaLeft() > 0;
    }

    /* ----------------------------------------------------------------
     | Relations
     ---------------------------------------------------------------- */

    public function tests(): HasMany
    {
        return $this->hasMany(Test::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function userPackages(): HasMany
    {
        return $this->hasMany(UserPackage::class);
    }

    /**
     * Paket yang masih aktif (belum expired & masih ada kuota).
     */
    public function activePackage(): ?UserPackage
    {
        return $this->userPackages()
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->with('package')
            ->latest()
            ->first();
    }

    /**
     * Apakah user punya UserPackage aktif yang membuka exam set ini.
     */
    public function hasActivePackageForExamSet(ExamSet $examSet): bool
    {
        $packageIds = $examSet->packages()->pluck('packages.id');

        if ($packageIds->isEmpty()) {
            return false;
        }

        return $this->userPackages()
            ->where('is_active', true)
            ->whereIn('package_id', $packageIds)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();
    }

    /**
     * Semua paket soal beserta status akses user (untuk halaman pilih paket soal).
     *
     * @return Collection<int, array{exam_set: ExamSet, accessible: bool}>
     */
    public function examSetAccessList(): Collection
    {
        return ExamSet::active()
            ->orderBy('order')
            ->orderBy('id')
            ->get()
            ->map(fn (ExamSet $set) => ['exam_set' => $set, 'accessible' => $set->isAccessibleBy($this)]);
    }
}
