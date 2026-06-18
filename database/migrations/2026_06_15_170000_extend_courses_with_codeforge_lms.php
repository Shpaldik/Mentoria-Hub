<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('student', 'teacher', 'admin') NOT NULL DEFAULT 'student'");
        }

        Schema::table('courses', function (Blueprint $table) {
            if (! Schema::hasColumn('courses', 'teacher_id')) {
                $table->foreignId('teacher_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('courses', 'slug')) {
                $table->string('slug')->nullable()->after('title')->unique();
            }

            if (! Schema::hasColumn('courses', 'difficulty_level')) {
                $table->enum('difficulty_level', ['beginner', 'intermediate', 'advanced'])->default('beginner')->after('level');
            }

            if (! Schema::hasColumn('courses', 'language')) {
                $table->string('language')->default('Русский')->after('difficulty_level');
            }

            if (! Schema::hasColumn('courses', 'is_published')) {
                $table->boolean('is_published')->default(true)->after('language');
            }

            if (! Schema::hasColumn('courses', 'materials')) {
                $table->json('materials')->nullable()->after('image_path');
            }
        });

        $teacherId = DB::table('users')->where('role', 'teacher')->value('id')
            ?? DB::table('users')->where('role', 'admin')->value('id');

        DB::table('courses')->orderBy('id')->get(['id', 'title', 'level', 'slug', 'teacher_id'])->each(function ($course) use ($teacherId) {
            $slug = $course->slug ?: Str::slug($course->title) ?: 'course-'.$course->id;
            $base = $slug;
            $counter = 2;

            while (DB::table('courses')->where('slug', $slug)->where('id', '!=', $course->id)->exists()) {
                $slug = $base.'-'.$counter++;
            }

            DB::table('courses')
                ->where('id', $course->id)
                ->update([
                    'slug' => $slug,
                    'teacher_id' => $course->teacher_id ?: $teacherId,
                    'difficulty_level' => match ($course->level) {
                        'Intermediate' => 'intermediate',
                        'Advanced' => 'advanced',
                        default => 'beginner',
                    },
                    'is_published' => true,
                ]);
        });

        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();

            $table->index(['course_id', 'order']);
        });

        Schema::table('lessons', function (Blueprint $table) {
            if (! Schema::hasColumn('lessons', 'module_id')) {
                $table->foreignId('module_id')->nullable()->after('course_id')->constrained('modules')->nullOnDelete();
            }

            if (! Schema::hasColumn('lessons', 'slug')) {
                $table->string('slug')->nullable()->after('title');
            }

            if (! Schema::hasColumn('lessons', 'description')) {
                $table->text('description')->nullable()->after('slug');
            }

            if (! Schema::hasColumn('lessons', 'duration_minutes')) {
                $table->unsignedInteger('duration_minutes')->nullable()->after('video_url');
            }

            if (! Schema::hasColumn('lessons', 'is_free')) {
                $table->boolean('is_free')->default(false)->after('duration_minutes');
            }

            $table->index(['module_id', 'order']);
        });

        DB::table('lessons')->orderBy('id')->get(['id', 'course_id', 'title', 'slug', 'content', 'video_url', 'order'])->each(function ($lesson) {
            $slug = $lesson->slug ?: Str::slug($lesson->title) ?: 'lesson-'.$lesson->id;
            $base = $slug;
            $counter = 2;

            while (DB::table('lessons')->where('course_id', $lesson->course_id)->where('slug', $slug)->where('id', '!=', $lesson->id)->exists()) {
                $slug = $base.'-'.$counter++;
            }

            DB::table('lessons')->where('id', $lesson->id)->update([
                'slug' => $slug,
                'description' => Str::limit(strip_tags((string) $lesson->content), 180),
                'duration_minutes' => 15 + ((int) $lesson->order * 2),
                'is_free' => (int) $lesson->order === 1,
            ]);
        });

        Schema::create('lesson_contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('title')->nullable();
            $table->longText('body')->nullable();
            $table->string('url')->nullable();
            $table->string('file_path')->nullable();
            $table->string('code_language')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();
        });

        DB::table('lessons')->orderBy('id')->get(['id', 'title', 'content', 'video_url'])->each(function ($lesson) {
            if ($lesson->video_url) {
                DB::table('lesson_contents')->insert([
                    'lesson_id' => $lesson->id,
                    'type' => 'youtube',
                    'title' => 'Видео',
                    'url' => $lesson->video_url,
                    'order' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('lesson_contents')->insert([
                'lesson_id' => $lesson->id,
                'type' => 'text',
                'title' => $lesson->title,
                'body' => nl2br(e((string) $lesson->content)),
                'order' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->longText('description')->nullable();
            $table->unsignedSmallInteger('max_score')->default(100);
            $table->timestamp('due_at')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['lesson_id', 'order']);
        });

        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->longText('answer_text')->nullable();
            $table->string('attachment_path')->nullable();
            $table->enum('status', ['submitted', 'reviewed'])->default('submitted');
            $table->unsignedSmallInteger('score')->nullable();
            $table->longText('feedback')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['assignment_id', 'student_id']);
            $table->index(['student_id', 'status']);
        });

        Schema::table('enrollments', function (Blueprint $table) {
            if (! Schema::hasColumn('enrollments', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('started_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            if (Schema::hasColumn('enrollments', 'completed_at')) {
                $table->dropColumn('completed_at');
            }
        });

        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('lesson_contents');

        Schema::table('lessons', function (Blueprint $table) {
            if (Schema::hasColumn('lessons', 'module_id')) {
                $table->dropConstrainedForeignId('module_id');
            }
            foreach (['slug', 'description', 'duration_minutes', 'is_free'] as $column) {
                if (Schema::hasColumn('lessons', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::dropIfExists('modules');

        Schema::table('courses', function (Blueprint $table) {
            foreach (['teacher_id', 'slug', 'difficulty_level', 'language', 'is_published', 'materials'] as $column) {
                if (Schema::hasColumn('courses', $column)) {
                    $column === 'teacher_id'
                        ? $table->dropConstrainedForeignId($column)
                        : $table->dropColumn($column);
                }
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('student', 'admin') NOT NULL DEFAULT 'student'");
        }
    }
};
