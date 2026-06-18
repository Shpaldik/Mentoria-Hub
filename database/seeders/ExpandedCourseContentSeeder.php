<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ExpandedCourseContentSeeder extends Seeder
{
    private const IMAGE_MAP = [
        'english' => [
            'https://images.unsplash.com/photo-1455390582262-044cdead277a?auto=format&fit=crop&w=1400&q=80',
            'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=1400&q=80',
            'https://images.unsplash.com/photo-1519389950473-47ba0277781c?auto=format&fit=crop&w=1400&q=80',
        ],
        'programming' => [
            'https://images.unsplash.com/photo-1555066931-4365d14bab8c?auto=format&fit=crop&w=1400&q=80',
            'https://images.unsplash.com/photo-1515879218367-8466d910aaa4?auto=format&fit=crop&w=1400&q=80',
            'https://images.unsplash.com/photo-1526379095098-d400fd0bf935?auto=format&fit=crop&w=1400&q=80',
        ],
        'sat' => [
            'https://images.unsplash.com/photo-1434030216411-0b793f4b4173?auto=format&fit=crop&w=1400&q=80',
            'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?auto=format&fit=crop&w=1400&q=80',
            'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&w=1400&q=80',
        ],
    ];

    public function run(): void
    {
        Course::query()
            ->with(['modules', 'lessons' => fn ($query) => $query->orderBy('order')])
            ->where('is_published', true)
            ->get()
            ->each(fn (Course $course) => $this->expandCourse($course));
    }

    private function expandCourse(Course $course): void
    {
        $track = $this->track($course);
        $profile = $this->profile($track);

        $course->update([
            'description' => $profile['course_description'],
        ]);

        $course->modules->each(function ($module, int $index) use ($profile): void {
            $module->update([
                'description' => $profile['modules'][$index % count($profile['modules'])],
            ]);
        });

        $course->lessons->values()->each(function (Lesson $lesson, int $index) use ($track, $profile): void {
            $lessonProfile = $this->lessonProfile($track, $lesson->title, $index);
            $lesson->update([
                'description' => $lessonProfile['description'],
                'content' => $lessonProfile['plain'],
                'video_url' => $lessonProfile['video'],
                'duration_minutes' => 28 + ($index % 5) * 6,
            ]);

            $this->upsertBlocks($lesson, $track, $lessonProfile, $profile, $index);
        });
    }

    private function upsertBlocks(Lesson $lesson, string $track, array $lessonProfile, array $profile, int $index): void
    {
        $blocks = [
            [
                'type' => 'text',
                'title' => 'Что получится после урока',
                'body' => $this->html([
                    $lessonProfile['outcome'],
                    'В конце урока у тебя должен остаться маленький артефакт: конспект, решение, абзац, таблица ошибок или черновик, который можно показать наставнику.',
                    'Работай по циклу: понять идею, повторить пример, сделать свой вариант, записать вывод и отметить один следующий шаг.',
                ]),
            ],
            [
                'type' => 'image',
                'title' => 'Визуальный контекст',
                'file_path' => $this->image($track, $index),
            ],
            [
                'type' => 'youtube',
                'title' => 'Видео-разбор',
                'url' => $lessonProfile['video'],
            ],
            [
                'type' => 'text',
                'title' => 'Разбор темы простым языком',
                'body' => $this->html($lessonProfile['theory']),
            ],
            [
                'type' => 'text',
                'title' => 'Практический пример',
                'body' => $this->html($lessonProfile['example']),
            ],
            [
                'type' => 'text',
                'title' => 'Чеклист качества',
                'body' => $this->checklist($lessonProfile['checklist']),
            ],
            [
                'type' => 'text',
                'title' => 'Мини-практика на 20 минут',
                'body' => $this->html($lessonProfile['practice']),
            ],
            [
                'type' => $lessonProfile['code'] ? 'code' : 'text',
                'title' => $lessonProfile['code'] ? 'Шаблон для самостоятельной работы' : 'Как сохранить результат в портфолио',
                'body' => $lessonProfile['code'] ?: $this->html($profile['portfolio']),
                'code_language' => $lessonProfile['code'] ? 'python' : null,
            ],
        ];

        foreach ($blocks as $blockIndex => $block) {
            LessonContent::updateOrCreate(
                [
                    'lesson_id' => $lesson->id,
                    'order' => 10 + ($blockIndex * 10),
                ],
                [
                    'type' => $block['type'],
                    'title' => $block['title'],
                    'body' => $block['body'] ?? null,
                    'url' => $block['url'] ?? null,
                    'file_path' => $block['file_path'] ?? null,
                    'code_language' => $block['code_language'] ?? null,
                ],
            );
        }
    }

    private function track(Course $course): string
    {
        $haystack = Str::lower($course->title.' '.implode(' ', $course->tags ?? []));

        if (Str::contains($haystack, ['sat', 'math'])) {
            return 'sat';
        }

        if (Str::contains($haystack, ['python', 'program', 'computer', 'код', 'программ'])) {
            return 'programming';
        }

        return 'english';
    }

    private function profile(string $track): array
    {
        return match ($track) {
            'programming' => [
                'course_description' => '<p>Большой практический курс по программированию для школьников: от логики программы и переменных до функций, циклов, мини-проектов и автопроверки. Каждый урок устроен как рабочая сессия: короткая теория, видео, пример кода, самостоятельная задача, чеклист отладки и результат для портфолио.</p><p>Цель курса не просто «выучить синтаксис», а научиться мыслить пошагово, объяснять свои решения, писать понятный код и собирать маленькие проекты для хакатонов, олимпиад и заявок.</p>',
                'modules' => [
                    'Фундамент: как программа читает данные, хранит значения, принимает решения и повторяет действия. В каждом уроке есть маленькая задача и привычка тестировать себя.',
                    'Практика: собираем решения из функций, проверяем крайние случаи, улучшаем читаемость кода и превращаем учебные задачи в портфолио-проекты.',
                ],
                'portfolio' => [
                    'Сохрани код в GitHub Gist или репозитории, добавь README из 5 строк: задача, входные данные, алгоритм, пример запуска, что улучшишь дальше.',
                    'Для хакатона особенно ценится не идеальный код, а понятное объяснение: почему выбран такой подход, какие ограничения есть и как ты проверил решение.',
                ],
            ],
            'sat' => [
                'course_description' => '<p>Расширенный курс подготовки к Digital SAT: структура экзамена, Reading & Writing, Math, тайм-менеджмент, разбор ошибок и недельный тренировочный цикл. Внутри уроков есть видео, стратегии, примеры, чеклисты и практические задания.</p><p>Курс помогает не зубрить хаотично, а строить систему: диагностировать слабое место, выбрать стратегию, отработать 20-30 минут, разобрать ошибки и перенести вывод в следующий подход.</p>',
                'modules' => [
                    'Понимаем формат Digital SAT, типы вопросов и то, как экзамен проверяет не память, а скорость выбора правильной стратегии.',
                    'Практикуемся в математике, чтении и review loop: каждая ошибка превращается в правило, пример и повторение через несколько дней.',
                ],
                'portfolio' => [
                    'Веди таблицу ошибок: дата, тип вопроса, причина ошибки, правильная стратегия, похожий пример для повторения.',
                    'Раз в неделю считай не только баллы, но и метрики: точность по темам, среднее время на вопрос, количество ошибок из-за невнимательности.',
                ],
            ],
            default => [
                'course_description' => '<p>Расширенный курс академического английского для заявок, эссе, интервью и учебных проектов. Уроки помогают перейти от «понимаю текст примерно» к уверенной структуре: тезис, доказательство, пример, вывод и понятная устная подача.</p><p>В каждом уроке есть видео, визуальный контекст, готовые фразы, практика на 20 минут и маленький результат для портфолио: абзац, самопрезентация, словарь заявки или черновик мотивационного ответа.</p>',
                'modules' => [
                    'Старт: учимся объяснять себя, читать академические тексты без паники и собирать словарь для заявок.',
                    'Практика: пишем мотивационные абзацы, говорим структурно, редактируем слабые места и сохраняем готовые фрагменты для портфолио.',
                ],
                'portfolio' => [
                    'Сохрани финальный текст в документ: заголовок, цель, 120-180 слов, 3 сильные фразы, 2 места для улучшения.',
                    'Через день перечитай работу вслух: если предложение трудно произнести, его почти всегда можно сделать короче и яснее.',
                ],
            ],
        };
    }

    private function lessonProfile(string $track, string $title, int $index): array
    {
        return match ($track) {
            'programming' => $this->programmingLesson($title, $index),
            'sat' => $this->satLesson($title, $index),
            default => $this->englishLesson($title, $index),
        };
    }

    private function englishLesson(string $title, int $index): array
    {
        $videos = ['https://www.youtube.com/watch?v=dUpZS1UcIew', 'https://www.youtube.com/watch?v=0ooiAIlGrXk', 'https://www.youtube.com/watch?v=gFXE9n7hrOI'];

        return [
            'description' => 'Расширенный урок по академическому английскому: структура, словарь, пример, видео и практика для заявки или портфолио.',
            'plain' => "Урок {$title}: разберись в цели коммуникации, собери ключевые фразы, напиши короткий черновик и проверь его по чеклисту ясности.",
            'video' => $videos[$index % count($videos)],
            'outcome' => 'Ты подготовишь один законченный фрагмент: самопрезентацию, академический абзац, ответ для заявки или набор фраз для интервью.',
            'theory' => [
                'Сильный академический текст строится вокруг одного тезиса. Если в абзаце две разные мысли, читатель теряет фокус, а заявка выглядит слабее.',
                'Используй структуру claim, evidence, reflection: сначала позиция, затем факт или пример, затем объяснение, почему это важно для твоей цели.',
                'Не пытайся звучать сложно. Хороший английский для заявки чаще ясный, конкретный и проверяемый: проект, действие, результат, следующий шаг.',
                'После чтения текста выписывай не отдельные красивые слова, а готовые связки: "I became interested in...", "This helped me understand...", "As a result...".',
            ],
            'example' => [
                'Слабый вариант: "I like programming because it is interesting." Он слишком общий и не показывает опыт.',
                'Сильнее: "I became interested in programming when I built a small calculator for my study plan. It showed me that code can turn a vague goal into a clear routine."',
                'Разница в том, что второй вариант содержит ситуацию, действие и вывод. Именно такие детали делают мотивационный ответ убедительным.',
            ],
            'checklist' => [
                'В первом предложении понятна главная мысль.',
                'Есть конкретный пример из учебы, проекта или личного опыта.',
                'Каждое длинное предложение можно прочитать вслух без сбоя.',
                'В конце есть вывод: чему ты научился и что сделаешь дальше.',
                'Текст не повторяет одну и ту же фразу разными словами.',
            ],
            'practice' => [
                'Напиши 120 слов по теме урока. Ограничение важно: оно заставляет выбрать главное, а не прятаться за длинным текстом.',
                'Подчеркни тезис, факт и вывод разными цветами. Если один цвет отсутствует, абзац пока не готов.',
                'Замени минимум 3 общие фразы на конкретные: не "many things", а "three weekly practice sessions"; не "good skills", а "clearer explanations".',
            ],
            'code' => null,
        ];
    }

    private function programmingLesson(string $title, int $index): array
    {
        $videos = ['https://www.youtube.com/watch?v=kqtD5dpn9C8', 'https://www.youtube.com/watch?v=eWRfhZUzrAc', 'https://www.youtube.com/watch?v=9Os0o3wzS_I'];

        return [
            'description' => 'Большой практический урок: объяснение идеи, видео, пример кода, чеклист отладки и задача для портфолио.',
            'plain' => "Урок {$title}: пойми модель решения, повтори пример, проверь крайние случаи и оформи результат так, чтобы его можно было показать на хакатоне.",
            'video' => $videos[$index % count($videos)],
            'outcome' => 'Ты напишешь маленькую программу или фрагмент алгоритма, который принимает входные данные, обрабатывает их и объяснимо возвращает результат.',
            'theory' => [
                'Программа работает надежно, когда ты явно понимаешь три вещи: какие данные входят, что с ними происходит и какой результат считается правильным.',
                'Переменные нужны не для "хранения всего подряд", а для именования важных идей. Хорошее имя переменной уже объясняет половину решения.',
                'Условия отвечают на вопрос "какой сценарий сейчас?", циклы отвечают на вопрос "что нужно повторить?", функции отвечают на вопрос "какую мысль можно переиспользовать?".',
                'Перед кодом напиши план из 3-5 шагов обычным языком. Если план мутный, код почти всегда получится хрупким.',
            ],
            'example' => [
                'Задача: по списку баллов понять, сколько результатов выше порога. Сначала определяем вход: список чисел и порог.',
                'Алгоритм: завести счетчик, пройти по каждому баллу, если балл не меньше порога, увеличить счетчик, затем вывести ответ.',
                'Крайние случаи: пустой список, все ниже порога, все выше порога, значение ровно равно порогу. Эти проверки часто ловят скрытые ошибки.',
            ],
            'checklist' => [
                'Код запускается без синтаксических ошибок.',
                'Есть минимум 3 теста: обычный, граничный и неожиданный.',
                'Имена переменных объясняют смысл, а не только тип данных.',
                'Повторяющиеся действия вынесены в цикл или функцию.',
                'После решения ты можешь объяснить алгоритм за 30 секунд.',
            ],
            'practice' => [
                'Возьми задачу урока и измени условие: добавь лимит, фильтр или второй режим работы.',
                'Запиши 5 тестов до запуска кода. Потом сравни ожидание и реальный вывод.',
                'Добавь короткий README: что делает программа, как запустить, пример ввода и пример вывода.',
            ],
            'code' => "# План решения\n# 1. Прочитать входные данные\n# 2. Проверить важные условия\n# 3. Посчитать ответ\n# 4. Вывести результат\n\nscores = [72, 91, 64, 88, 100]\nthreshold = 80\npassed = 0\n\nfor score in scores:\n    if score >= threshold:\n        passed += 1\n\nprint(passed)\n",
        ];
    }

    private function satLesson(string $title, int $index): array
    {
        $videos = ['https://www.youtube.com/watch?v=gMGQHSUFRCU', 'https://www.youtube.com/watch?v=1bTkbmHx944', 'https://www.youtube.com/watch?v=5JHEGV7dCtc'];

        return [
            'description' => 'Расширенный SAT-урок: стратегия, видео, пример вопроса, тайминг, чеклист ошибок и мини-тренировка.',
            'plain' => "Урок {$title}: выбери стратегию для типа вопроса, потренируй тайминг и занеси ошибки в review loop.",
            'video' => $videos[$index % count($videos)],
            'outcome' => 'Ты получишь одну рабочую стратегию для конкретного типа SAT-вопросов и добавишь ее в личную таблицу ошибок.',
            'theory' => [
                'Digital SAT проверяет не только знание темы, но и скорость распознавания типа вопроса. Чем быстрее ты понимаешь тип, тем меньше тратишь сил.',
                'Для Reading & Writing сначала ищи функцию предложения: оно вводит идею, доказывает, уточняет или противопоставляет?',
                'Для Math не начинай с вычислений вслепую. Сначала определи форму: линейное уравнение, проценты, функция, система, геометрия или статистика.',
                'Главный рост приходит из review loop: ошибка, причина, правило, похожий вопрос через 2-3 дня.',
            ],
            'example' => [
                'Если вопрос просит evidence, не выбирай вариант, который просто звучит умно. Ищи вариант, который прямо подтверждает конкретный тезис.',
                'Если Math-вопрос выглядит длинным, перепиши данные в короткие переменные. Часто задача становится обычным уравнением в одну строку.',
                'После ответа спроси себя: "Я решил это стратегией или угадал по ощущению?" Угаданные правильные ответы тоже нужно разбирать.',
            ],
            'checklist' => [
                'Я определил тип вопроса до выбора ответа.',
                'Я отметил, сколько времени ушло на решение.',
                'Я понимаю, почему правильный вариант правильный.',
                'Я понимаю, почему мой неправильный вариант был привлекательным.',
                'Я записал правило, которое можно применить в похожем вопросе.',
            ],
            'practice' => [
                'Реши 6 вопросов одного типа с таймером. Не смешивай темы: цель не объем, а узнавание паттерна.',
                'После каждого вопроса поставь метку: уверенно, сомневался, угадал. Разбирай не только ошибки, но и угадывания.',
                'Сформулируй одно правило на следующую тренировку. Например: "В evidence-вопросах сначала называю тезис своими словами".',
            ],
            'code' => null,
        ];
    }

    private function image(string $track, int $index): string
    {
        $images = self::IMAGE_MAP[$track] ?? self::IMAGE_MAP['english'];

        return $images[$index % count($images)];
    }

    private function html(array $paragraphs): string
    {
        return collect($paragraphs)
            ->map(fn (string $paragraph) => '<p>'.e($paragraph).'</p>')
            ->implode('');
    }

    private function checklist(array $items): string
    {
        return '<ul>'.collect($items)->map(fn (string $item) => '<li>'.e($item).'</li>')->implode('').'</ul>';
    }
}
