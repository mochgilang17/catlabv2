<?php

namespace App\Services;

use App\Models\ExamSet;
use App\Models\Test;
use App\Models\TestAnswer;
use App\Models\TestQuestion;
use App\Models\User;
use App\Models\UserPackage;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Menangani pembuatan sesi tes, penyimpanan jawaban, dan penilaian.
 *
 * Semua operasi yang mengubah kuota dibungkus dalam DB transaction + row lock
 * untuk mencegah race condition (double-decrement saat refresh / double submit).
 */
class TestService
{
    /**
     * Membuat sesi tes baru untuk user berdasarkan paket soal tetap.
     *
     * @param  int  $examSetId  ID paket soal yang dipilih
     */
    public function startTest(User $user, int $examSetId): Test
    {
        $duration = (int) setting('default_duration', config('catlab.default_duration', 60));

        return DB::transaction(function () use ($user, $examSetId, $duration) {
            // Lock row user untuk mencegah race condition pada kuota
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            // Cegah user memulai tes baru jika masih ada sesi in_progress
            $ongoing = Test::where('user_id', $lockedUser->id)
                ->where('status', Test::STATUS_IN_PROGRESS)
                ->first();

            if ($ongoing) {
                return $ongoing;
            }

            $examSet = ExamSet::whereKey($examSetId)->active()->first();

            if (! $examSet) {
                throw new RuntimeException('Paket soal tidak tersedia.');
            }

            if (! $examSet->isAccessibleBy($lockedUser)) {
                throw new RuntimeException('Paket soal ini terkunci. Beli paket untuk membukanya.');
            }

            // Tentukan sumber kuota: gratis dulu, lalu kuota paket aktif
            [$quotaSource, $userPackage] = $this->resolveQuota($lockedUser);

            if ($quotaSource === null) {
                throw new RuntimeException('Kuota tes Anda telah habis. Silakan beli paket untuk melanjutkan.');
            }

            $questions = $this->pickQuestions($examSet, $userPackage);

            if ($questions->isEmpty()) {
                throw new RuntimeException('Paket soal ini belum memiliki soal. Silakan pilih paket lain.');
            }

            // Kurangi kuota
            if ($quotaSource === 'free') {
                $lockedUser->increment('free_quota_used');
            } else {
                $lockedUser->increment('paid_quota_used');
                $userPackage->increment('quota_used');
            }

            $now = now();

            $test = Test::create([
                'user_id' => $lockedUser->id,
                'user_package_id' => $userPackage?->id,
                'exam_set_id' => $examSet->id,
                'quota_source' => $quotaSource,
                'status' => Test::STATUS_IN_PROGRESS,
                'total_questions' => $questions->count(),
                'duration_minutes' => $duration,
                'started_at' => $now,
            ]);

            $order = 1;
            foreach ($questions as $question) {
                TestQuestion::create([
                    'test_id' => $test->id,
                    'question_id' => $question->id,
                    'category_id' => $question->category_id,
                    'order' => $order++,
                ]);
            }

            return $test;
        });
    }

    /**
     * Tentukan sumber kuota user.
     *
     * @return array{0: ?string, 1: ?UserPackage}
     */
    protected function resolveQuota(User $user): array
    {
        if ($user->freeQuotaLeft() > 0) {
            return ['free', null];
        }

        $userPackage = UserPackage::where('user_id', $user->id)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->whereColumn('quota_used', '<', 'quota')
            ->lockForUpdate()
            ->orderBy('expires_at')
            ->first();

        if ($userPackage) {
            return ['paid', $userPackage];
        }

        return [null, null];
    }

    /**
     * Ambil soal anggota paket soal yang aktif.
     */
    protected function pickQuestions(ExamSet $examSet, ?UserPackage $userPackage)
    {
        $questions = $examSet->questions()
            ->where('questions.is_active', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->get();

        // Batasi sesuai kategori yang diizinkan paket pembelian (jika ada).
        $allowedByPackage = $userPackage?->package?->accessibleCategoryIds();

        if (! empty($allowedByPackage)) {
            $questions = $questions->filter(
                fn ($question) => in_array($question->category_id, $allowedByPackage, true)
            )->values();
        }

        return $questions;
    }

    /**
     * Simpan jawaban user untuk satu soal dalam sesi tes.
     * Mengembalikan true jika berhasil. Tidak memberi tahu jawaban benar ke frontend.
     */
    public function saveAnswer(Test $test, int $testQuestionId, ?int $optionId): void
    {
        // Pastikan sesi masih berjalan
        if (! $test->isInProgress()) {
            throw new RuntimeException('Sesi tes ini sudah selesai.');
        }

        // Batas waktu ditegakkan di server: jangan hanya mengandalkan timer
        // di browser. Jika waktu habis, tes langsung diselesaikan otomatis.
        if ($test->remainingSeconds() <= 0) {
            $this->finishTest($test, auto: true);

            throw new RuntimeException('Waktu pengerjaan telah habis. Tes diselesaikan otomatis.');
        }

        $testQuestion = TestQuestion::where('test_id', $test->id)
            ->whereKey($testQuestionId)
            ->firstOrFail();

        // Validasi opsi benar-benar milik soal tersebut
        $label = null;
        if ($optionId) {
            $option = $testQuestion->question->options()->whereKey($optionId)->first();
            if (! $option) {
                throw new RuntimeException('Pilihan jawaban tidak valid.');
            }
            $label = $option->label;
        }

        TestAnswer::updateOrCreate(
            ['test_id' => $test->id, 'test_question_id' => $testQuestion->id],
            [
                'question_id' => $testQuestion->question_id,
                'question_option_id' => $optionId,
                'selected_label' => $label,
                'score' => 0,
                'is_correct' => null,
            ]
        );
    }

    /**
     * Selesaikan tes: hitung nilai, simpan hasil. Idempotent (aman jika dipanggil ulang).
     */
    public function finishTest(Test $test, bool $auto = false): Test
    {
        return DB::transaction(function () use ($test, $auto) {
            $locked = Test::whereKey($test->id)->lockForUpdate()->firstOrFail();

            // Sudah selesai -> kembalikan apa adanya (mencegah double scoring)
            if (! $locked->isInProgress()) {
                return $locked;
            }

            $testQuestions = TestQuestion::where('test_id', $locked->id)
                ->with(['question.options', 'question.category'])
                ->get();

            $totalScore = 0.0;
            $scores = ['TWK' => 0.0, 'TIU' => 0.0, 'TKP' => 0.0];
            $correct = 0;
            $wrong = 0;
            $unanswered = 0;

            foreach ($testQuestions as $tq) {
                $question = $tq->question;
                $answer = TestAnswer::where('test_id', $locked->id)
                    ->where('test_question_id', $tq->id)
                    ->first();

                $points = 0.0;

                if (! $answer || ! $answer->question_option_id) {
                    $unanswered++;
                    if ($answer) {
                        $answer->update(['score' => 0, 'is_correct' => false]);
                    }
                } else {
                    $selected = $question->options->firstWhere('id', $answer->question_option_id);

                    if ($question->isWeighted()) {
                        // Soal berbobot (TKP): nilai dari bobot opsi terpilih
                        $points = (float) ($selected?->weight ?? 0);
                        $answer->update([
                            'score' => $points,
                            // dianggap "benar" bila bernilai > 0 untuk keperluan statistik
                            'is_correct' => $points > 0,
                        ]);
                        if ($points > 0) {
                            $correct++;
                        } else {
                            $wrong++;
                        }
                    } else {
                        $correctOption = $question->options->firstWhere('is_correct', true);
                        $isCorrect = $correctOption && $selected
                            && $selected->id === $correctOption->id;

                        // Pilihan Ganda: Benar +5, Salah -1, Kosong 0
                        $points = $isCorrect ? 5.0 : -1.0;
                        $answer->update([
                            'score' => $points,
                            'is_correct' => (bool) $isCorrect,
                        ]);

                        if ($isCorrect) {
                            $correct++;
                        } else {
                            $wrong++;
                        }
                    }

                    // Klasifikasi kategori untuk skor per subtes
                    $groupName = $this->categoryGroupCode($question->category?->name ?? '');
                    if (isset($scores[$groupName])) {
                        $scores[$groupName] += $points;
                    }
                }

                $totalScore += $points;
            }

            // Waktu pengerjaan
            $spent = $locked->started_at
                ? (int) abs(now()->diffInSeconds($locked->started_at))
                : 0;
            // Batasi maksimal sesuai durasi
            $spent = min($spent, $locked->duration_minutes * 60);

            $locked->update([
                'status' => $auto ? Test::STATUS_EXPIRED : Test::STATUS_COMPLETED,
                'score' => round($totalScore, 2),
                'score_twk' => round($scores['TWK'], 2),
                'score_tiu' => round($scores['TIU'], 2),
                'score_tkp' => round($scores['TKP'], 2),
                'correct_count' => $correct,
                'wrong_count' => $wrong,
                'unanswered_count' => $unanswered,
                'time_spent_seconds' => $spent,
                'finished_at' => now(),
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Petakan nama kategori ke kode subtes (TWK/TIU/TKP).
     */
    protected function categoryGroupCode(string $name): string
    {
        $upper = strtoupper($name);
        foreach (['TWK', 'TIU', 'TKP'] as $code) {
            if (str_contains($upper, $code)) {
                return $code;
            }
        }

        return '';
    }
}
