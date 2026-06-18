<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Assignment;
use App\Models\Lesson;
use App\Models\LessonContent;
use App\Models\LessonProgress;
use App\Models\Module;
use App\Models\Opportunity;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Mentoria Admin',
            'email' => 'admin@mentoria.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'grade' => null,
            'interests' => null,
            'subjects' => null,
            'goals' => null,
            'onboarded' => true,
        ]);

        $student = User::create([
            'name' => 'Amina Student',
            'email' => 'student@mentoria.test',
            'password' => Hash::make('password'),
            'role' => 'student',
            'grade' => 10,
            'interests' => ['Programming', 'STEM', 'English/IELTS', 'SAT-prep'],
            'subjects' => ['Computer Science', 'English', 'SAT'],
            'goals' => ['university', 'olympiads', 'internships'],
            'onboarded' => true,
        ]);

        $teacher = User::create([
            'name' => 'Dana Teacher',
            'email' => 'teacher@mentoria.test',
            'password' => Hash::make('password'),
            'role' => 'teacher',
            'grade' => null,
            'interests' => null,
            'subjects' => null,
            'goals' => null,
            'onboarded' => true,
        ]);

        $opportunities = collect([
            ['title' => 'Central Asian STEM Olympiad', 'category' => 'STEM', 'format' => 'hybrid', 'grade_min' => 8, 'grade_max' => 11, 'tags' => ['STEM', 'Science', 'olympiads'], 'image_path' => 'https://images.unsplash.com/photo-1532094349884-543bc11b234d?auto=format&fit=crop&w=1200&q=80'],
            ['title' => 'Astana Youth Hackathon: Smart Cities', 'category' => 'Programming', 'format' => 'offline', 'grade_min' => 9, 'grade_max' => 11, 'tags' => ['Programming', 'STEM', 'hackathon'], 'image_path' => 'https://images.unsplash.com/photo-1515879218367-8466d910aaa4?auto=format&fit=crop&w=1200&q=80'],
            ['title' => 'Global Scholars Summer School', 'category' => 'Science', 'format' => 'online', 'grade_min' => 10, 'grade_max' => 11, 'tags' => ['Science', 'English/IELTS', 'English', 'university'], 'image_path' => 'https://images.unsplash.com/photo-1532187643603-ba119ca4109e?auto=format&fit=crop&w=1200&q=80'],
            ['title' => 'Kazakhstan Finance Challenge', 'category' => 'Finance', 'format' => 'online', 'grade_min' => 9, 'grade_max' => 11, 'tags' => ['Finance', 'Business'], 'image_path' => 'https://images.unsplash.com/photo-1554224155-6726b3ff858f?auto=format&fit=crop&w=1200&q=80'],
            ['title' => 'Impact Lab Teen Fellowship', 'category' => 'Social Impact', 'format' => 'hybrid', 'grade_min' => 8, 'grade_max' => 11, 'tags' => ['Social Impact', 'Leadership'], 'image_path' => 'https://images.unsplash.com/photo-1521791136064-7986c2920216?auto=format&fit=crop&w=1200&q=80'],
            ['title' => 'Junior Business Case Cup', 'category' => 'Business', 'format' => 'offline', 'grade_min' => 9, 'grade_max' => 11, 'tags' => ['Business', 'Finance'], 'image_path' => 'https://images.unsplash.com/photo-1552664730-d307ca884978?auto=format&fit=crop&w=1200&q=80'],
            ['title' => 'AI for Good Student Challenge', 'category' => 'Programming', 'format' => 'online', 'grade_min' => 10, 'grade_max' => 11, 'tags' => ['Programming', 'Science', 'AI'], 'image_path' => 'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=1200&q=80'],
            ['title' => 'National Science Project Fair', 'category' => 'Science', 'format' => 'offline', 'grade_min' => 8, 'grade_max' => 11, 'tags' => ['Science', 'Research'], 'image_path' => 'https://images.unsplash.com/photo-1507413245164-6160d8298b31?auto=format&fit=crop&w=1200&q=80'],
            ['title' => 'Future Leaders Scholarship', 'category' => 'Social Impact', 'format' => 'online', 'grade_min' => 11, 'grade_max' => 11, 'tags' => ['Leadership', 'university', 'English/IELTS', 'English'], 'image_path' => 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=1200&q=80'],
            ['title' => 'Data Science Bootcamp for Teens', 'category' => 'STEM', 'format' => 'hybrid', 'grade_min' => 9, 'grade_max' => 11, 'tags' => ['STEM', 'Programming', 'Computer Science', 'Science'], 'image_path' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=1200&q=80'],
            ['title' => 'SAT Excellence Microgrant', 'category' => 'Finance', 'format' => 'online', 'grade_min' => 10, 'grade_max' => 11, 'tags' => ['SAT-prep', 'SAT', 'university', 'Finance'], 'image_path' => 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?auto=format&fit=crop&w=1200&q=80'],
            ['title' => 'Entrepreneurship Sprint Almaty', 'category' => 'Business', 'format' => 'offline', 'grade_min' => 8, 'grade_max' => 11, 'tags' => ['Business', 'Leadership'], 'image_path' => 'https://images.unsplash.com/photo-1556761175-b413da4baf72?auto=format&fit=crop&w=1200&q=80'],
        ])->map(function (array $item, int $index) {
            return Opportunity::create([
                ...$item,
                'description' => 'Отборочная программа для школьников, которые хотят собрать сильное портфолио, попробовать проектную работу и получить обратную связь от менторов.',
                'deadline' => now()->addDays(18 + ($index * 9))->toDateString(),
                'requirements' => 'Короткая анкета, мотивационное письмо и подтверждение класса. Для некоторых треков нужен проект или базовый английский.',
                'apply_link' => 'https://example.com/mentoria-opportunity-'.$index,
            ]);
        });

        $courseData = [
            [
                'title' => 'Английский для академического успеха',
                'level' => 'Beginner',
                'image_path' => 'https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?auto=format&fit=crop&w=1200&q=80',
                'tags' => ['English/IELTS', 'English', 'IELTS', 'university'],
                'lessons' => [
                    ['Academic introductions', true],
                    ['Reading strategies for articles', false],
                    ['Writing a motivation paragraph', true],
                    ['Speaking with structure', false],
                    ['Vocabulary for applications', true],
                ],
            ],
            [
                'title' => 'Основы программирования',
                'level' => 'Beginner',
                'image_path' => 'https://images.unsplash.com/photo-1515879218367-8466d910aaa4?auto=format&fit=crop&w=1200&q=80',
                'tags' => ['Programming', 'Computer Science', 'STEM'],
                'lessons' => [
                    ['Как мыслит программа', false],
                    ['Переменные и типы данных', true],
                    ['Условия и циклы', true],
                    ['Функции и декомпозиция', false],
                    ['Мини-проект: калькулятор целей', true],
                ],
            ],
            [
                'title' => 'Подготовка к SAT',
                'level' => 'Intermediate',
                'image_path' => 'https://images.unsplash.com/photo-1434030216411-0b793f4b4173?auto=format&fit=crop&w=1200&q=80',
                'tags' => ['SAT-prep', 'SAT', 'Mathematics', 'university', 'STEM'],
                'lessons' => [
                    ['Структура Digital SAT', false],
                    ['Math: linear equations', true],
                    ['Reading: evidence questions', true],
                    ['Time management', false],
                    ['Practice review loop', true],
                ],
            ],
        ];

        collect($courseData)->each(function (array $data) use ($student, $teacher) {
            $course = Course::create([
                'teacher_id' => $teacher->id,
                'title' => $data['title'],
                'slug' => Str::slug($data['title']),
                'description' => 'Асинхронный курс Mentoria с короткими уроками, практикой и мини-тестами, который можно проходить в удобном темпе.',
                'level' => $data['level'],
                'difficulty_level' => match ($data['level']) {
                    'Intermediate' => 'intermediate',
                    'Advanced' => 'advanced',
                    default => 'beginner',
                },
                'language' => 'Русский',
                'is_published' => true,
                'image_path' => $data['image_path'],
                'materials' => [],
                'tags' => $data['tags'],
            ]);

            $modules = [
                Module::create([
                    'course_id' => $course->id,
                    'title' => 'Старт и контекст',
                    'description' => 'Быстро входим в тему и понимаем, зачем навык нужен портфолио.',
                    'order' => 1,
                ]),
                Module::create([
                    'course_id' => $course->id,
                    'title' => 'Практика и результат',
                    'description' => 'Делаем небольшие задания, которые можно показать ментору.',
                    'order' => 2,
                ]),
            ];

            collect($data['lessons'])->each(function (array $lessonData, int $index) use ($course, $modules) {
                $lesson = Lesson::create([
                    'course_id' => $course->id,
                    'module_id' => $modules[$index < 2 ? 0 : 1]->id,
                    'title' => $lessonData[0],
                    'slug' => Str::slug($lessonData[0]) ?: 'lesson-'.($index + 1),
                    'description' => 'Короткий урок с понятной задачей и практическим результатом.',
                    'content' => "В этом уроке ты разберёшь ключевую идею темы, увидишь практический пример и получишь короткое задание для портфолио.\n\nСфокусируйся на одном конкретном навыке: сначала посмотри объяснение, затем выпиши 2-3 вывода и примени их на своём учебном проекте.",
                    'video_url' => null,
                    'duration_minutes' => 12 + ($index * 3),
                    'is_free' => $index === 0,
                    'order' => $index + 1,
                    'has_quiz' => $lessonData[1],
                ]);

                LessonContent::create([
                    'lesson_id' => $lesson->id,
                    'type' => 'text',
                    'title' => 'Ключевая идея',
                    'body' => '<p>Разбери тему маленькими шагами: сначала пойми цель, затем сделай один практический пример и сохрани результат в портфолио.</p>',
                    'order' => 1,
                ]);

                if ($index % 2 === 0) {
                    Assignment::create([
                        'lesson_id' => $lesson->id,
                        'title' => 'Практика: результат урока',
                        'description' => '<p>Опиши, что ты сделал после урока, и приложи короткий фрагмент работы или ссылку на черновик.</p>',
                        'max_score' => 100,
                        'due_at' => now()->addDays(14 + $index),
                        'order' => 1,
                        'is_published' => true,
                    ]);
                }

                if ($lesson->has_quiz) {
                    Quiz::create([
                        'lesson_id' => $lesson->id,
                        'questions' => [
                            [
                                'question' => 'Что лучше всего делать после короткого урока?',
                                'options' => ['Сразу закрыть платформу', 'Сформулировать вывод и применить на практике', 'Пропустить практику'],
                                'correct_index' => 1,
                            ],
                            [
                                'question' => 'Какой подход помогает удерживать прогресс?',
                                'options' => ['Маленькие регулярные шаги', 'Один рывок раз в месяц', 'Только теория без проверки'],
                                'correct_index' => 0,
                            ],
                        ],
                    ]);
                }
            });

            $enrollment = Enrollment::create([
                'user_id' => $student->id,
                'course_id' => $course->id,
                'progress' => 0,
                'started_at' => now()->subDays(4),
            ]);

            $firstLesson = $course->lessons()->first();
            LessonProgress::create([
                'user_id' => $student->id,
                'lesson_id' => $firstLesson->id,
                'completed' => true,
                'completed_at' => now()->subDays(2),
            ]);

            $enrollment->update(['progress' => (int) round(100 / max($course->lessons()->count(), 1))]);
        });

        $student->savedOpportunities()->sync($opportunities->take(4)->pluck('id')->all());

        $this->call([
            CodeForgeLmsSeeder::class,
            ExpandedCourseContentSeeder::class,
        ]);
    }
}
