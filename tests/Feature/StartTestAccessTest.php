<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ExamSet;
use App\Models\ExamSetQuestion;
use App\Models\Question;
use App\Models\User;
use App\Services\TestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StartTestAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeSetWithQuestion(array $attrs): ExamSet
    {
        $cat = Category::create(['name' => 'TWK', 'slug' => 'twk', 'scoring_type' => 'correct', 'is_active' => true]);
        $q = Question::create(['category_id' => $cat->id, 'question_text' => 'Soal?', 'scoring_type' => 'correct', 'is_active' => true]);
        $set = ExamSet::create(array_merge(['name' => 'S', 'slug' => 's', 'is_active' => true], $attrs));
        ExamSetQuestion::create(['exam_set_id' => $set->id, 'question_id' => $q->id, 'order' => 1]);

        return $set;
    }

    public function test_user_tidak_bisa_mulai_paket_terkunci(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true, 'free_quota' => 5]);
        $set = $this->makeSetWithQuestion(['is_free' => false]);

        $this->expectException(\RuntimeException::class);
        app(TestService::class)->startTest($user, $set->id);
    }

    public function test_user_bisa_mulai_paket_gratis(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true, 'free_quota' => 5]);
        $set = $this->makeSetWithQuestion(['is_free' => true]);

        $test = app(TestService::class)->startTest($user, $set->id);
        $this->assertSame('in_progress', $test->status);
    }
}
