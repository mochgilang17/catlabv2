<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    use HasFactory;

    public const SCORING_CORRECT = 'correct';

    public const SCORING_WEIGHTED = 'weighted';

    protected $fillable = [
        'category_id',
        'subcategory_id',
        'question_text',
        'image_path',
        'explanation',
        'scoring_type',
        'order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'subcategory_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('order');
    }

    public function examSetQuestions(): HasMany
    {
        return $this->hasMany(ExamSetQuestion::class);
    }

    public function isWeighted(): bool
    {
        return $this->scoring_type === self::SCORING_WEIGHTED;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
