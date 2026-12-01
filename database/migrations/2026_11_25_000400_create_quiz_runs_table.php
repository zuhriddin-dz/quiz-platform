<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_runs', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();

            // Exactly one of these two is set.
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('guest_token', 26)->nullable();

            $table->string('mode', 16);

            $table->json('question_order');
            $table->json('option_orders')->nullable();
            $table->string('salt', 64)->nullable();

            $table->unsignedSmallInteger('current_index')->default(0);
            $table->timestamp('current_issued_at', precision: 3)->nullable();

            $table->string('status', 16)->default('in_progress');
            $table->string('failure_reason', 16)->nullable();
            $table->unsignedSmallInteger('reached')->default(0);

            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();

            // R2.3
            $table->index('guest_token');

            $table->index(['quiz_id', 'user_id', 'status']);
            $table->index(['quiz_id', 'guest_token', 'status']);

            // Creator analytics and public stats aggregate per quiz by status.
            $table->index(['quiz_id', 'status']);

            // My plays: this user's attempts, most recent first (R7.6).
            $table->index(['user_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_runs');
    }
};
