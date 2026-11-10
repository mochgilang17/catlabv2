<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuestionImageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->category = Category::create([
            'name' => 'TWK',
            'slug' => 'twk',
            'scoring_type' => 'correct',
            'is_active' => true,
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => $this->category->id,
            'question_text' => 'Perhatikan gambar berikut, manakah pola yang benar?',
            'scoring_type' => 'correct',
            'is_active' => 1,
            'options' => [
                ['label' => 'A', 'option_text' => 'Pola pertama', 'is_correct' => 0, 'weight' => 0],
                ['label' => 'B', 'option_text' => 'Pola kedua', 'is_correct' => 1, 'weight' => 0],
            ],
        ], $overrides);
    }

    public function test_admin_bisa_menyimpan_gambar_soal_dan_gambar_opsi(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.questions.store'), $this->payload([
                'image' => UploadedFile::fake()->image('soal.png', 800, 600),
                'options' => [
                    ['label' => 'A', 'option_text' => 'Pola pertama', 'is_correct' => 0, 'weight' => 0,
                        'image' => UploadedFile::fake()->image('opsi-a.png', 200, 200)],
                    ['label' => 'B', 'option_text' => 'Pola kedua', 'is_correct' => 1, 'weight' => 0],
                ],
            ]))
            ->assertRedirect(route('admin.questions.index'));

        $question = Question::with('options')->firstOrFail();

        $this->assertNotNull($question->image_path);
        Storage::disk('public')->assertExists($question->image_path);

        $optionA = $question->options->firstWhere('label', 'A');
        $this->assertNotNull($optionA->image_path);
        Storage::disk('public')->assertExists($optionA->image_path);

        $optionB = $question->options->firstWhere('label', 'B');
        $this->assertNull($optionB->image_path);
    }

    public function test_gambar_soal_lama_dihapus_saat_diganti_dan_gambar_opsi_tetap_tersimpan(): void
    {
        $this->actingAs($this->admin)->post(route('admin.questions.store'), $this->payload([
            'image' => UploadedFile::fake()->image('lama.png'),
            'options' => [
                ['label' => 'A', 'option_text' => 'Pola pertama', 'is_correct' => 0, 'weight' => 0,
                    'image' => UploadedFile::fake()->image('opsi-a.png')],
                ['label' => 'B', 'option_text' => 'Pola kedua', 'is_correct' => 1, 'weight' => 0],
            ],
        ]));

        $question = Question::with('options')->firstOrFail();
        $oldQuestionImage = $question->image_path;
        $optionImage = $question->options->firstWhere('label', 'A')->image_path;

        $this->actingAs($this->admin)
            ->put(route('admin.questions.update', $question), $this->payload([
                'image' => UploadedFile::fake()->image('baru.png'),
                'options' => [
                    ['label' => 'A', 'option_text' => 'Pola pertama', 'is_correct' => 0, 'weight' => 0],
                    ['label' => 'B', 'option_text' => 'Pola kedua', 'is_correct' => 1, 'weight' => 0],
                ],
            ]))
            ->assertRedirect(route('admin.questions.index'));

        $question->refresh()->load('options');

        $this->assertNotSame($oldQuestionImage, $question->image_path);
        Storage::disk('public')->assertMissing($oldQuestionImage);
        Storage::disk('public')->assertExists($question->image_path);

        // Opsi tanpa upload baru tetap memakai gambar lamanya.
        $this->assertSame($optionImage, $question->options->firstWhere('label', 'A')->image_path);
        Storage::disk('public')->assertExists($optionImage);
    }

    public function test_gambar_ikut_terhapus_saat_soal_dihapus(): void
    {
        $this->actingAs($this->admin)->post(route('admin.questions.store'), $this->payload([
            'image' => UploadedFile::fake()->image('soal.png'),
            'options' => [
                ['label' => 'A', 'option_text' => 'Pola pertama', 'is_correct' => 0, 'weight' => 0,
                    'image' => UploadedFile::fake()->image('opsi-a.png')],
                ['label' => 'B', 'option_text' => 'Pola kedua', 'is_correct' => 1, 'weight' => 0],
            ],
        ]));

        $question = Question::with('options')->firstOrFail();
        $paths = array_filter(array_merge(
            [$question->image_path],
            $question->options->pluck('image_path')->all()
        ));

        $this->actingAs($this->admin)
            ->delete(route('admin.questions.destroy', $question))
            ->assertRedirect(route('admin.questions.index'));

        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_file_bukan_gambar_ditolak(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.questions.store'), $this->payload([
                'image' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('image');

        $this->assertSame(0, Question::count());
    }
}
