<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\AssignmentTest;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonContent;
use App\Models\Module;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CodeForgeLmsSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = User::updateOrCreate(
            ['email' => 'teacher@mentoria.test'],
            [
                'name' => 'Dana Teacher',
                'password' => Hash::make('password'),
                'role' => 'teacher',
                'grade' => null,
                'interests' => null,
                'subjects' => null,
                'goals' => null,
                'onboarded' => true,
            ],
        );

        Course::query()->with('lessons.assignments', 'modules')->get()->each(function (Course $course) use ($teacher) {
            $course->update([
                'teacher_id' => $course->teacher_id ?: $teacher->id,
                'slug' => $course->slug ?: $this->uniqueCourseSlug($course),
                'difficulty_level' => $course->difficulty_level ?: $this->difficultyFromLevel($course->level),
                'language' => $course->language ?: 'Русский',
                'is_published' => $course->is_published ?? true,
                'materials' => $course->materials ?: [],
            ]);

            if ($course->modules()->count() === 0) {
                Module::create([
                    'course_id' => $course->id,
                    'title' => 'Старт и теория',
                    'description' => 'Короткий вход в тему, базовые понятия и цель курса.',
                    'order' => 1,
                ]);

                Module::create([
                    'course_id' => $course->id,
                    'title' => 'Практика и проект',
                    'description' => 'Задания, мини-проект и материалы для закрепления.',
                    'order' => 2,
                ]);
            }

            $modules = $course->modules()->orderBy('order')->get()->values();
            $lessons = $course->lessons()->orderBy('order')->get();
            $splitAt = max((int) ceil($lessons->count() / 2), 1);

            $lessons->each(function (Lesson $lesson, int $index) use ($course, $modules, $splitAt) {
                $module = $modules[$index < $splitAt ? 0 : min(1, $modules->count() - 1)] ?? null;

                $lesson->update([
                    'module_id' => $lesson->module_id ?: $module?->id,
                    'slug' => $lesson->slug ?: $this->uniqueLessonSlug($lesson),
                    'description' => $lesson->description ?: 'Урок с коротким объяснением, примером и практическим шагом.',
                    'duration_minutes' => $lesson->duration_minutes ?: 12 + ($index * 3),
                    'is_free' => $lesson->is_free ?? $index === 0,
                ]);

                LessonContent::firstOrCreate(
                    [
                        'lesson_id' => $lesson->id,
                        'type' => 'text',
                        'order' => 1,
                    ],
                    [
                        'title' => 'Материал урока',
                        'body' => nl2br(e($lesson->content)),
                    ],
                );

                Assignment::firstOrCreate(
                    [
                        'lesson_id' => $lesson->id,
                        'order' => 1,
                    ],
                    [
                        'title' => 'Практика по уроку',
                        'description' => '<p>Опиши, что ты сделал после урока, и приложи ссылку или фрагмент результата.</p>',
                        'max_score' => 100,
                        'due_at' => now()->addDays(10 + $index),
                        'is_published' => true,
                    ],
                );
            });
        });

        $this->seedPythonAutoCheckCourse($teacher);
    }

    private function seedPythonAutoCheckCourse(User $teacher): void
    {
        $course = Course::updateOrCreate(
            ['slug' => 'python-start-autocheck'],
            [
                'teacher_id' => $teacher->id,
                'title' => 'Python Start: задачи с автопроверкой',
                'description' => 'Практический курс по программированию: ученик пишет код прямо на платформе, запускает публичные тесты и отправляет решение на автоматическую проверку.',
                'level' => 'Beginner',
                'difficulty_level' => 'beginner',
                'language' => 'Русский',
                'is_published' => true,
                'image_path' => 'https://images.unsplash.com/photo-1526379095098-d400fd0bf935?auto=format&fit=crop&w=1200&q=80',
                'materials' => [],
                'tags' => ['Programming', 'Python', 'Computer Science', 'STEM'],
            ],
        );

        $syntaxModule = Module::updateOrCreate(
            ['course_id' => $course->id, 'title' => 'Основы синтаксиса'],
            [
                'description' => 'Ввод, вывод, переменные и простая логика.',
                'order' => 1,
            ],
        );

        $practiceModule = Module::updateOrCreate(
            ['course_id' => $course->id, 'title' => 'Домашняя практика'],
            [
                'description' => 'Задачи, которые нужно отправить на автопроверку.',
                'order' => 2,
            ],
        );

        $lessons = [
            [
                'module' => $syntaxModule,
                'title' => 'Ввод, вывод и арифметика',
                'slug' => 'input-output-arithmetic',
                'order' => 1,
                'is_free' => true,
                'content' => 'Научимся читать числа из input(), складывать их и выводить результат через print().',
                'assignment' => [
                    'title' => 'Сумма двух чисел',
                    'placement' => 'lesson',
                    'description' => '<p>Даны два целых числа в одной строке. Выведите их сумму.</p>',
                    'starter_code' => "a, b = map(int, input().split())\n# выведите сумму\n",
                    'tests' => [
                        ['name' => 'Пример 1', 'input' => "2 3\n", 'expected_output' => "5\n", 'is_hidden' => false, 'points' => 1],
                        ['name' => 'Нули', 'input' => "0 0\n", 'expected_output' => "0\n", 'is_hidden' => false, 'points' => 1],
                        ['name' => 'Скрытый тест с отрицательным числом', 'input' => "-4 10\n", 'expected_output' => "6\n", 'is_hidden' => true, 'points' => 2],
                    ],
                ],
            ],
            [
                'module' => $syntaxModule,
                'title' => 'Условия if/else',
                'slug' => 'conditions-if-else',
                'order' => 2,
                'is_free' => false,
                'content' => 'Разберем ветвления: программа может выполнять разные действия в зависимости от условия.',
                'assignment' => [
                    'title' => 'Четное или нечетное',
                    'placement' => 'lesson',
                    'description' => '<p>Дано одно целое число. Если оно четное, выведите <code>even</code>, иначе выведите <code>odd</code>.</p>',
                    'starter_code' => "n = int(input())\n# напишите условие\n",
                    'tests' => [
                        ['name' => 'Четное число', 'input' => "8\n", 'expected_output' => "even\n", 'is_hidden' => false, 'points' => 1],
                        ['name' => 'Нечетное число', 'input' => "7\n", 'expected_output' => "odd\n", 'is_hidden' => false, 'points' => 1],
                        ['name' => 'Скрытый тест с нулем', 'input' => "0\n", 'expected_output' => "even\n", 'is_hidden' => true, 'points' => 2],
                    ],
                ],
            ],
            [
                'module' => $practiceModule,
                'title' => 'Циклы и накопление суммы',
                'slug' => 'loops-sum',
                'order' => 3,
                'is_free' => false,
                'content' => 'Циклы помогают повторять одно действие несколько раз и постепенно накапливать результат.',
                'assignment' => [
                    'title' => 'Сумма от 1 до n',
                    'placement' => 'homework',
                    'description' => '<p>Дано число <code>n</code>. Выведите сумму всех чисел от 1 до <code>n</code> включительно.</p>',
                    'starter_code' => "n = int(input())\nanswer = 0\n# используйте цикл\nprint(answer)\n",
                    'tests' => [
                        ['name' => 'Маленькое n', 'input' => "5\n", 'expected_output' => "15\n", 'is_hidden' => false, 'points' => 1],
                        ['name' => 'Один элемент', 'input' => "1\n", 'expected_output' => "1\n", 'is_hidden' => false, 'points' => 1],
                        ['name' => 'Скрытый большой тест', 'input' => "100\n", 'expected_output' => "5050\n", 'is_hidden' => true, 'points' => 3],
                    ],
                ],
            ],
        ];

        foreach ($lessons as $lessonData) {
            $lesson = Lesson::updateOrCreate(
                ['course_id' => $course->id, 'slug' => $lessonData['slug']],
                [
                    'module_id' => $lessonData['module']->id,
                    'title' => $lessonData['title'],
                    'description' => 'Короткий урок с кодовой практикой и автоматической проверкой.',
                    'content' => $lessonData['content'],
                    'video_url' => null,
                    'duration_minutes' => 15,
                    'is_free' => $lessonData['is_free'],
                    'order' => $lessonData['order'],
                    'has_quiz' => false,
                ],
            );

            LessonContent::updateOrCreate(
                [
                    'lesson_id' => $lesson->id,
                    'type' => 'text',
                    'order' => 1,
                ],
                [
                    'title' => 'Теория перед задачей',
                    'body' => '<p>'.e($lessonData['content']).'</p>',
                ],
            );

            $assignmentData = $lessonData['assignment'];
            $assignment = Assignment::updateOrCreate(
                [
                    'lesson_id' => $lesson->id,
                    'title' => $assignmentData['title'],
                ],
                [
                    'description' => $assignmentData['description'],
                    'type' => 'code',
                    'placement' => $assignmentData['placement'],
                    'code_language' => 'python',
                    'starter_code' => $assignmentData['starter_code'],
                    'attempts_limit' => null,
                    'time_limit_ms' => 2000,
                    'memory_limit_kb' => null,
                    'compare_mode' => 'trim',
                    'max_score' => 100,
                    'due_at' => now()->addDays(14 + $lessonData['order']),
                    'order' => 1,
                    'is_published' => true,
                ],
            );

            $assignment->codeTests()->delete();

            foreach ($assignmentData['tests'] as $index => $testData) {
                AssignmentTest::create([
                    'assignment_id' => $assignment->id,
                    'name' => $testData['name'],
                    'input' => $testData['input'],
                    'expected_output' => $testData['expected_output'],
                    'is_hidden' => $testData['is_hidden'],
                    'points' => $testData['points'],
                    'order' => $index + 1,
                ]);
            }
        }
    }

    private function uniqueCourseSlug(Course $course): string
    {
        $base = Str::slug($course->title) ?: 'course-'.$course->id;
        $slug = $base;
        $index = 2;

        while (Course::where('slug', $slug)->whereKeyNot($course->id)->exists()) {
            $slug = $base.'-'.$index++;
        }

        return $slug;
    }

    private function uniqueLessonSlug(Lesson $lesson): string
    {
        $base = Str::slug($lesson->title) ?: 'lesson-'.$lesson->id;
        $slug = $base;
        $index = 2;

        while (Lesson::where('course_id', $lesson->course_id)->where('slug', $slug)->whereKeyNot($lesson->id)->exists()) {
            $slug = $base.'-'.$index++;
        }

        return $slug;
    }

    private function difficultyFromLevel(?string $level): string
    {
        return match ($level) {
            'Intermediate' => 'intermediate',
            'Advanced' => 'advanced',
            default => 'beginner',
        };
    }
}
