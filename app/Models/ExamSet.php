<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ExamSet extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_free',
        'is_active',
        'order',
    ];

    protected function casts(): array
    {
        return [
            'is_free' => 'boolean',
            'is_active' => 'boolean',
            'order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ExamSet $examSet) {
            if (empty($examSet->slug)) {
                $examSet->slug = static::generateSlug($examSet->name);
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

    public function examSetQuestions(): HasMany
    {
        return $this->hasMany(ExamSetQuestion::class)->orderBy('order');
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'exam_set_questions')
            ->withPivot('order')
            ->orderBy('exam_set_questions.order');
    }

    public function questionIdsUsedInOtherSets(): Collection
    {
        return ExamSetQuestion::query()
            ->where('exam_set_id', '!=', $this->getKey())
            ->pluck('question_id')
            ->map(fn ($id) => (int) $id);
    }

    public function tests(): HasMany
    {
        return $this->hasMany(Test::class);
    }

    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(Package::class, 'exam_set_package');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFree($query)
    {
        return $query->where('is_free', true);
    }

    /**
     * Apakah user boleh mengerjakan paket soal ini.
     * Gratis = semua user. Berbayar = butuh paket aktif yang membukanya.
     */
    public function isAccessibleBy(User $user): bool
    {
        if ($this->is_free) {
            return true;
        }

        return $user->hasActivePackageForExamSet($this);
    }
}
