<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->char('label', 1); // A, B, C, D, E
            $table->text('option_text');
            // Untuk soal 'correct': is_correct = true untuk satu opsi
            // Untuk soal 'weighted': nilai bobot disimpan di weight (1-5)
            $table->boolean('is_correct')->default(false);
            $table->unsignedInteger('weight')->default(0);
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();

            $table->unique(['question_id', 'label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_options');
    }
};
