<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ExamSet;
use App\Models\ExamSetQuestion;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StartTestFlowTest extends TestCase
{
    use RefreshDatabase;

    private function freeSetWithQuestion(): ExamSet
    {
        $cat = Category::create(['name' => 'TWK', 'slug' => 'twk', 'scoring_type' => 'correct', 'is_active' => true]);
        $q = Question::create(['category_id' => $cat->id, 'question_text' => 'Soal?', 'scoring_type' => 'correct', 'is_active' => true]);
        $set = ExamSet::create(['name' => 'Paket Gratis', 'slug' => 'gratis', 'is_free' => true, 'is_active' => true]);
        ExamSetQuestion::create(['exam_set_id' => $set->id, 'question_id' => $q->id, 'order' => 1]);

        return $set;
    }

    public function test_user_bisa_mulai_tes_lewat_post_dengan_exam_set_id(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true, 'free_quota' => 5]);
        $set = $this->freeSetWithQuestion();

        $response = $this->actingAs($user)->post(route('user.tests.store'), [
            'exam_set_id' => $set->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tests', ['user_id' => $user->id, 'exam_set_id' => $set->id, 'status' => 'in_progress']);
    }
}
