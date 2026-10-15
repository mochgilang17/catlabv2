<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Package extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'quota',
        'valid_days',
        'features',
        'category_ids',
        'is_active',
        'coming_soon',
        'order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'quota' => 'integer',
            'valid_days' => 'integer',
            'category_ids' => 'array',
            'features' => 'array',
            'is_active' => 'boolean',
            'coming_soon' => 'boolean',
            'order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Package $package) {
            if (empty($package->slug)) {
                $package->slug = static::generateSlug($package->name);
            }
        });
    }

    public static function generateSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.(++$i);
        }

        return $slug;
    }

    public function userPackages(): HasMany
    {
        return $this->hasMany(UserPackage::class);
    }

    public function examSets(): BelongsToMany
    {
        return $this->belongsToMany(ExamSet::class, 'exam_set_package');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Daftar id kategori yang dapat diakses paket ini.
     * Null = semua kategori.
     */
    public function accessibleCategoryIds(): ?array
    {
        return $this->category_ids ?: null;
    }
}
