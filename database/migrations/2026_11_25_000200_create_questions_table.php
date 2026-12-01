<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table): void {
            $table->id();

            // R2.5 — deleting a draft takes its questions with it.
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();

            $table->unsignedSmallInteger('position');
            $table->string('prompt', 200);
            $table->json('options');
            $table->unsignedTinyInteger('correct_option_index')->nullable();

            $table->timestamps();

            $table->index(['quiz_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
