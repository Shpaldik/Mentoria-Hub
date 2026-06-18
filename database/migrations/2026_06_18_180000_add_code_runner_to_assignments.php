<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            if (! Schema::hasColumn('assignments', 'type')) {
                $table->string('type')->default('text')->after('description');
            }

            if (! Schema::hasColumn('assignments', 'placement')) {
                $table->string('placement')->default('lesson')->after('type');
            }

            if (! Schema::hasColumn('assignments', 'code_language')) {
                $table->string('code_language')->nullable()->after('placement');
            }

            if (! Schema::hasColumn('assignments', 'starter_code')) {
                $table->longText('starter_code')->nullable()->after('code_language');
            }

            if (! Schema::hasColumn('assignments', 'attempts_limit')) {
                $table->unsignedSmallInteger('attempts_limit')->nullable()->after('starter_code');
            }

            if (! Schema::hasColumn('assignments', 'time_limit_ms')) {
                $table->unsignedInteger('time_limit_ms')->default(2000)->after('attempts_limit');
            }

            if (! Schema::hasColumn('assignments', 'memory_limit_kb')) {
                $table->unsignedInteger('memory_limit_kb')->nullable()->after('time_limit_ms');
            }

            if (! Schema::hasColumn('assignments', 'compare_mode')) {
                $table->string('compare_mode')->default('trim')->after('memory_limit_kb');
            }
        });

        Schema::create('assignment_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->longText('input')->nullable();
            $table->longText('expected_output');
            $table->boolean('is_hidden')->default(false);
            $table->unsignedSmallInteger('points')->default(1);
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();

            $table->index(['assignment_id', 'order']);
        });

        Schema::table('assignment_submissions', function (Blueprint $table) {
            if (! Schema::hasColumn('assignment_submissions', 'code')) {
                $table->longText('code')->nullable()->after('answer_text');
            }

            if (! Schema::hasColumn('assignment_submissions', 'language')) {
                $table->string('language')->nullable()->after('code');
            }

            if (! Schema::hasColumn('assignment_submissions', 'runner_status')) {
                $table->string('runner_status')->nullable()->after('status');
            }

            if (! Schema::hasColumn('assignment_submissions', 'stdout')) {
                $table->longText('stdout')->nullable()->after('runner_status');
            }

            if (! Schema::hasColumn('assignment_submissions', 'stderr')) {
                $table->longText('stderr')->nullable()->after('stdout');
            }

            if (! Schema::hasColumn('assignment_submissions', 'execution_time_ms')) {
                $table->unsignedInteger('execution_time_ms')->nullable()->after('stderr');
            }

            if (! Schema::hasColumn('assignment_submissions', 'memory_kb')) {
                $table->unsignedInteger('memory_kb')->nullable()->after('execution_time_ms');
            }

            if (! Schema::hasColumn('assignment_submissions', 'passed_tests')) {
                $table->unsignedSmallInteger('passed_tests')->default(0)->after('memory_kb');
            }

            if (! Schema::hasColumn('assignment_submissions', 'total_tests')) {
                $table->unsignedSmallInteger('total_tests')->default(0)->after('passed_tests');
            }

            if (! Schema::hasColumn('assignment_submissions', 'attempts_count')) {
                $table->unsignedSmallInteger('attempts_count')->default(0)->after('total_tests');
            }
        });

        Schema::create('assignment_test_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assignment_test_id')->nullable()->constrained('assignment_tests')->nullOnDelete();
            $table->string('status');
            $table->longText('actual_output')->nullable();
            $table->longText('expected_output')->nullable();
            $table->longText('stderr')->nullable();
            $table->unsignedInteger('execution_time_ms')->nullable();
            $table->unsignedInteger('memory_kb')->nullable();
            $table->timestamps();

            $table->index(['assignment_submission_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_test_results');

        Schema::table('assignment_submissions', function (Blueprint $table) {
            foreach ([
                'code',
                'language',
                'runner_status',
                'stdout',
                'stderr',
                'execution_time_ms',
                'memory_kb',
                'passed_tests',
                'total_tests',
                'attempts_count',
            ] as $column) {
                if (Schema::hasColumn('assignment_submissions', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::dropIfExists('assignment_tests');

        Schema::table('assignments', function (Blueprint $table) {
            foreach ([
                'type',
                'placement',
                'code_language',
                'starter_code',
                'attempts_limit',
                'time_limit_ms',
                'memory_limit_kb',
                'compare_mode',
            ] as $column) {
                if (Schema::hasColumn('assignments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
