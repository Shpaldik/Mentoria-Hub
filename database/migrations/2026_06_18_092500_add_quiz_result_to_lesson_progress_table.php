<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lesson_progress', function (Blueprint $table) {
            $table->json('quiz_answers')->nullable()->after('completed_at');
            $table->unsignedSmallInteger('quiz_score')->nullable()->after('quiz_answers');
            $table->unsignedSmallInteger('quiz_total')->nullable()->after('quiz_score');
            $table->timestamp('quiz_submitted_at')->nullable()->after('quiz_total');
        });
    }

    public function down(): void
    {
        Schema::table('lesson_progress', function (Blueprint $table) {
            $table->dropColumn([
                'quiz_answers',
                'quiz_score',
                'quiz_total',
                'quiz_submitted_at',
            ]);
        });
    }
};
