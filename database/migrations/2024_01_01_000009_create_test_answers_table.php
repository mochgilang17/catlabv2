<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_id')->constrained('tests')->cascadeOnDelete();
            $table->foreignId('test_question_id')->constrained('test_questions')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->foreignId('question_option_id')->nullable()->constrained('question_options')->nullOnDelete();
            // snapshot label jawaban (A-E) untuk keperluan review
            $table->char('selected_label', 1)->nullable();
            // Nilai yang diperoleh untuk soal ini (hasil kalkulasi backend)
            $table->decimal('score', 8, 2)->default(0);
            $table->boolean('is_correct')->nullable();
            $table->timestamps();

            $table->unique(['test_id', 'test_question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_answers');
    }
};
