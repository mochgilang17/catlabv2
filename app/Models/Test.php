<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Test extends Model
{
    use HasFactory;

    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_ABANDONED = 'abandoned';

    protected $fillable = [
        'user_id',
        'user_package_id',
        'exam_set_id',
        'quota_source',
        'status',
        'total_questions',
        'duration_minutes',
        'time_spent_seconds',
        'score',
        'score_twk',
        'score_tiu',
        'score_tkp',
        'correct_count',
        'wrong_count',
        'unanswered_count',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'score_twk' => 'decimal:2',
            'score_tiu' => 'decimal:2',
            'score_tkp' => 'decimal:2',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function userPackage(): BelongsTo
    {
        return $this->belongsTo(UserPackage::class);
    }

    public function examSet(): BelongsTo
    {
        return $this->belongsTo(ExamSet::class);
    }

    public function testQuestions(): HasMany
    {
        return $this->hasMany(TestQuestion::class)->orderBy('order');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(TestAnswer::class);
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Batas waktu selesai berdasarkan waktu mulai + durasi.
     */
    public function deadline(): ?\Carbon\Carbon
    {
        if (! $this->started_at) {
            return null;
        }
        return $this->started_at->copy()->addMinutes($this->duration_minutes);
    }

    public function remainingSeconds(): int
    {
        $deadline = $this->deadline();
        if (! $deadline) {
            return $this->duration_minutes * 60;
        }
        // Carbon 3: now()->diffInSeconds($deadline) negatif jika deadline di masa depan.
        // Gunakan selisih absolut agar konsisten.
        return max(0, (int) abs(now()->diffInSeconds($deadline)));
    }

    public function durationFormatted(): string
    {
        $s = (int) $this->time_spent_seconds;
        $h = intdiv($s, 3600);
        $m = intdiv($s % 3600, 60);
        $sec = $s % 60;
        if ($h > 0) {
            return sprintf('%d jam %d menit', $h, $m);
        }
        return sprintf('%d menit %d detik', $m, $sec);
    }
}
