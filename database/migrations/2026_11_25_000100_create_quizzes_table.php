<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quizzes', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();

            $table->foreignId('user_id')->constrained()->restrictOnDelete();

            $table->string('title', 80);
            $table->text('description')->nullable();

            $table->string('mode', 16);
            $table->unsignedSmallInteger('seconds_per_question');

            $table->string('status', 16)->default('draft');
            $table->boolean('is_listed')->default(true);
            $table->timestamp('published_at')->nullable();

            // R2.4 — cached aggregates, all excluding the creator's own runs.
            $table->unsignedInteger('upvotes_count')->default(0);
            $table->unsignedInteger('runs_count')->default(0);
            $table->unsignedInteger('passes_count')->default(0);
            $table->unsignedBigInteger('reached_sum')->default(0);

            $table->timestamps();

            $table->index(['status', 'is_listed']);
            $table->index('upvotes_count');
            $table->index('runs_count');
            $table->index('published_at');

            // Creator Studio lists one creator's quizzes, newest first.
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quizzes');
    }
};
