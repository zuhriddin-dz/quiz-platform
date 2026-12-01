<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('run_answers', function (Blueprint $table): void {
            $table->id();

            // R2.5 — answers follow their run, and runs follow their quiz.
            $table->foreignUlid('quiz_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();

            $table->unsignedTinyInteger('chosen_option_index')->nullable();
            $table->boolean('is_correct');
            $table->string('failure_reason', 16)->nullable();
            $table->unsignedInteger('time_ms');

            $table->timestamp('created_at')->nullable();

            // Replaying one run's answers, in order.
            $table->index('quiz_run_id');

            $table->index(['question_id', 'is_correct']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('run_answers');
    }
};
