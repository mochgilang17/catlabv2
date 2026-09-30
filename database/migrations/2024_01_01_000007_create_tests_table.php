<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_package_id')->nullable()->constrained('user_packages')->nullOnDelete();
            // sumber kuota: 'free' atau 'paid'
            $table->enum('quota_source', ['free', 'paid'])->default('free');
            $table->enum('status', ['in_progress', 'completed', 'expired', 'abandoned'])->default('in_progress');
            $table->unsignedInteger('total_questions')->default(0);
            $table->unsignedInteger('duration_minutes')->default(100);
            $table->unsignedInteger('time_spent_seconds')->default(0);
            $table->decimal('score', 8, 2)->default(0);
            $table->decimal('score_twk', 8, 2)->default(0);
            $table->decimal('score_tiu', 8, 2)->default(0);
            $table->decimal('score_tkp', 8, 2)->default(0);
            $table->unsignedInteger('correct_count')->default(0);
            $table->unsignedInteger('wrong_count')->default(0);
            $table->unsignedInteger('unanswered_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tests');
    }
};
