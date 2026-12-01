<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('quizzes')->where('mode', '!=', 'casual')->update(['mode' => 'casual']);
        DB::table('quiz_runs')->where('mode', '!=', 'casual')->update(['mode' => 'casual']);

        Schema::table('quizzes', function (Blueprint $table): void {
            $table->dropColumn('mode');
        });

        Schema::table('quiz_runs', function (Blueprint $table): void {
            $table->dropColumn(['mode', 'option_orders', 'current_index', 'current_issued_at']);
        });
    }

    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table): void {
            $table->string('mode', 16)->default('casual');
        });

        Schema::table('quiz_runs', function (Blueprint $table): void {
            $table->string('mode', 16)->default('casual');
            $table->json('option_orders')->nullable();
            $table->unsignedSmallInteger('current_index')->default(0);
            $table->timestamp('current_issued_at', precision: 3)->nullable();
        });
    }
};
