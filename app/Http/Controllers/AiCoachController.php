<?php

namespace App\Http\Controllers;

use App\Models\AiCoachMessage;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Opportunity;
use App\Services\AiService;
use App\Services\OpportunityFitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AiCoachController extends Controller
{
    public function history(Request $request): JsonResponse
    {
        $user = $request->user();
        $messages = $user->aiCoachMessages()
            ->oldest()
            ->get(['role', 'content', 'created_at'])
            ->map(fn (AiCoachMessage $message) => [
                'role' => $message->role,
                'text' => $message->content,
                'created_at' => $message->created_at->toIso8601String(),
            ]);

        return response()->json([
            'messages' => $messages,
            'greeting' => $this->greeting($user),
        ]);
    }

    public function send(Request $request, AiService $ai, OpportunityFitService $fitService): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'context' => ['nullable', 'array'],
            'context.type' => ['nullable', 'string', 'in:lesson,opportunity'],
            'context.course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'context.lesson_id' => ['nullable', 'integer', 'exists:lessons,id'],
            'context.opportunity_id' => ['nullable', 'integer', 'exists:opportunities,id'],
        ]);

        $user = $request->user()->load(['savedOpportunities', 'enrollments.course']);
        $pageContext = $this->pageContext($data['context'] ?? [], $user, $fitService);

        $user->aiCoachMessages()->create([
            'role' => 'user',
            'content' => $data['message'],
        ]);

        $history = $user->aiCoachMessages()
            ->latest()
            ->take(10)
            ->get(['role', 'content'])
            ->reverse()
            ->map(fn (AiCoachMessage $message) => [
                'role' => $message->role,
                'content' => $message->content,
            ])
            ->values()
            ->all();

        $reply = $ai->generateText($this->systemPrompt($user, $pageContext), '', $history)
            ?? $this->mockReply($user, $data['message'], $pageContext);

        $user->aiCoachMessages()->create([
            'role' => 'assistant',
            'content' => $reply,
        ]);

        return response()->json(['reply' => $reply]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->user()->aiCoachMessages()->delete();

        return response()->json([
            'ok' => true,
            'greeting' => $this->greeting($request->user()),
        ]);
    }

    public function __invoke(Request $request, AiService $ai, OpportunityFitService $fitService): JsonResponse
    {
        return $this->send($request, $ai, $fitService);
    }

    private function systemPrompt($user, ?array $pageContext = null): string
    {
        $interests = implode(', ', $user->interests ?? []);
        $subjects = implode(', ', $user->subjects ?? []);
        $goals = implode(', ', $user->goals ?? []);
        $courses = $user->enrollments
            ->map(fn (Enrollment $enrollment) => "{$enrollment->course->title}: {$enrollment->progress}%")
            ->implode('; ');
        $saved = $user->savedOpportunities
            ->map(fn (Opportunity $opportunity) => "{$opportunity->title} до {$opportunity->deadline->format('Y-m-d')}")
            ->implode('; ');
        $locale = app()->getLocale();
        $context = '';

        if ($pageContext && $pageContext['type'] === 'lesson') {
            $context = " Сейчас ученик находится на уроке \"{$pageContext['lesson_title']}\" курса \"{$pageContext['course_title']}\". Описание урока: {$pageContext['lesson_description']}. Материалы урока: {$pageContext['lesson_content']}. Задания урока: {$pageContext['assignments']}. Вопросы теста: {$pageContext['quiz_questions']}. Если вопрос ученика связан с текущим уроком, опирайся именно на эти данные, объясняй простыми словами и предлагай следующий маленький шаг.";
        }

        if ($pageContext && $pageContext['type'] === 'opportunity') {
            $context = " Сейчас ученик смотрит возможность \"{$pageContext['title']}\". Категория: {$pageContext['category']}. Дедлайн: {$pageContext['deadline']}. Требования: {$pageContext['requirements']}. Fit score: {$pageContext['fit_score']}%. Readiness: {$pageContext['readiness_score']}%. Причины соответствия: {$pageContext['fit_reasons']}. Пробелы: {$pageContext['gaps']}. Рекомендованный курс: {$pageContext['recommended_course']}. Помогай превратить интерес в готовую заявку: чеклист, черновик мотивации, следующий урок, короткий план на сегодня.";
        }

        return "Ты AI-наставник Mentoria Hub. Помогаешь ученику {$user->grade} класса с интересами {$interests} и предметами {$subjects} находить подходящие курсы и возможности на платформе, отвечать на образовательные вопросы, напоминать о дедлайнах, мотивировать. Используй данные о его прогрессе и сохранённых возможностях, когда это релевантно. Цели: {$goals}. Курсы: ".($courses ?: 'нет').'. Сохранённые возможности: '.($saved ?: 'нет').'.'.$context." Отвечай кратко (2-5 предложений), дружелюбно, на языке: {$locale}.";
    }

    private function greeting($user): string
    {
        $interests = implode(', ', array_slice($user->interests ?? [], 0, 3));

        return match (app()->getLocale()) {
            'en' => "Hi, {$user->name}! I am your Mentoria AI mentor. I can help with courses, deadlines, and next steps".($interests ? " around {$interests}." : '.'),
            'kk' => "Сәлем, {$user->name}! Мен сенің Mentoria AI-тәлімгеріңмін. Курстар, дедлайндар және келесі қадамдар бойынша көмектесемін".($interests ? ": {$interests}." : '.'),
            default => "Привет, {$user->name}! Я твой AI-наставник Mentoria. Помогу с курсами, дедлайнами и следующими шагами".($interests ? " по интересам: {$interests}." : '.'),
        };
    }

    private function pageContext(array $context, $user, OpportunityFitService $fitService): ?array
    {
        return match ($context['type'] ?? null) {
            'lesson' => $this->lessonContext($context, $user),
            'opportunity' => $this->opportunityContext($context, $user, $fitService),
            default => null,
        };
    }

    private function lessonContext(array $context, $user): ?array
    {
        if (($context['type'] ?? null) !== 'lesson' || empty($context['lesson_id'])) {
            return null;
        }

        $lesson = Lesson::query()
            ->with([
                'course',
                'contents' => fn ($query) => $query->orderBy('order'),
                'assignments' => fn ($query) => $query->where('is_published', true)->orderBy('order'),
                'quiz',
            ])
            ->find($context['lesson_id']);

        if (! $lesson || (($context['course_id'] ?? null) && (int) $context['course_id'] !== (int) $lesson->course_id)) {
            return null;
        }

        $isStaff = $user->hasRole(['admin', 'teacher']);
        $isEnrolled = $user->enrollments->contains('course_id', $lesson->course_id)
            || Enrollment::where('user_id', $user->id)->where('course_id', $lesson->course_id)->exists();

        if (! $isStaff && ! $lesson->is_free && ! $isEnrolled) {
            return null;
        }

        $content = $lesson->contents
            ->map(function ($content) {
                $body = filled($content->body) ? strip_tags((string) $content->body) : '';
                $url = filled($content->url) ? " URL: {$content->url}" : '';

                return trim("{$content->title}: {$body}{$url}");
            })
            ->filter()
            ->implode(' | ');

        $assignments = $lesson->assignments
            ->map(fn ($assignment) => "{$assignment->title}: ".strip_tags((string) $assignment->description))
            ->implode(' | ');

        $quizQuestions = collect($lesson->quiz?->questions ?? [])
            ->pluck('question')
            ->filter()
            ->implode(' | ');

        return [
            'type' => 'lesson',
            'course_title' => $lesson->course->title,
            'lesson_title' => $lesson->title,
            'lesson_description' => Str::limit($lesson->description ?: 'нет описания', 500),
            'lesson_content' => Str::limit($content ?: strip_tags((string) $lesson->content), 1800),
            'assignments' => Str::limit($assignments ?: 'нет заданий', 600),
            'quiz_questions' => Str::limit($quizQuestions ?: 'нет теста', 500),
        ];
    }

    private function opportunityContext(array $context, $user, OpportunityFitService $fitService): ?array
    {
        if (($context['type'] ?? null) !== 'opportunity' || empty($context['opportunity_id'])) {
            return null;
        }

        $opportunity = Opportunity::find($context['opportunity_id']);

        if (! $opportunity) {
            return null;
        }

        $application = $user->opportunityApplications()
            ->where('opportunity_id', $opportunity->id)
            ->first();
        $fit = $fitService->analyzeOpportunity($opportunity, $user);
        $readiness = $fitService->readiness($opportunity, $user, $application);

        return [
            'type' => 'opportunity',
            'title' => $opportunity->title,
            'category' => $opportunity->category,
            'deadline' => $opportunity->deadline->format('Y-m-d'),
            'requirements' => Str::limit($opportunity->requirements, 800),
            'fit_score' => $fit['score'],
            'readiness_score' => $readiness['score'],
            'fit_reasons' => implode(' ', $fit['reasons']),
            'gaps' => implode(' ', $fit['gaps']),
            'recommended_course' => $readiness['recommended_course']?->title ?: 'нет',
        ];
    }

    private function mockReply($user, string $message, ?array $pageContext = null): string
    {
        $message = Str::lower($message);

        if ($pageContext && $pageContext['type'] === 'opportunity' && Str::contains($message, ['draft', 'черновик', 'motivation', 'мотивац', 'заявк', 'application'])) {
            return match (app()->getLocale()) {
                'en' => "Draft: I am interested in {$pageContext['title']} because it matches my current focus and gives me a chance to turn my learning into a real project. My next step is to strengthen the application with one relevant course result and a clear portfolio link.",
                'kk' => "Черновик: Мен {$pageContext['title']} мүмкіндігіне қызығамын, өйткені ол менің мақсаттарыма сай және оқуымды нақты жобаға айналдыруға көмектеседі. Келесі қадамым - бір релевантты курс нәтижесін және портфолио сілтемесін қосу.",
                default => "Черновик: Я хочу податься на «{$pageContext['title']}», потому что эта возможность совпадает с моими интересами и поможет превратить обучение в реальный результат. Следующий шаг - усилить заявку релевантным уроком, коротким проектом и понятной ссылкой на портфолио.",
            };
        }

        if ($pageContext && $pageContext['type'] === 'opportunity' && Str::contains($message, ['улучш', 'improve', 'chance', 'шанс', 'requirements', 'требован'])) {
            return match (app()->getLocale()) {
                'en' => "Your fit is {$pageContext['fit_score']}% and readiness is {$pageContext['readiness_score']}%. Today I would finish the recommended course step, write one motivation paragraph, and add a portfolio link before submitting.",
                'kk' => "Сәйкестік {$pageContext['fit_score']}%, дайындық {$pageContext['readiness_score']}%. Бүгін ұсынылған курстың бір қадамын аяқтап, мотивациялық абзац жазып, портфолио сілтемесін қосқан дұрыс.",
                default => "Сейчас твой fit - {$pageContext['fit_score']}%, readiness - {$pageContext['readiness_score']}%. Сегодня лучше закрыть рекомендованный шаг по курсу, написать один мотивационный абзац и добавить ссылку на проект перед отправкой.",
            };
        }

        if ($pageContext && $pageContext['type'] === 'lesson' && Str::contains($message, ['урок', 'lesson', 'тема', 'объясни', 'что', 'почему', 'қалай', 'сабақ'])) {
            return match (app()->getLocale()) {
                'en' => "You are on \"{$pageContext['lesson_title']}\" in \"{$pageContext['course_title']}\". Focus on the main idea from the lesson, then write 2-3 takeaways and complete the assignment step by step.",
                'kk' => "Сен қазір \"{$pageContext['course_title']}\" курсындағы \"{$pageContext['lesson_title']}\" сабағындасың. Алдымен негізгі ойды түсініп, 2-3 қорытынды жаз да, тапсырманы шағын қадамдармен орында.",
                default => "Ты сейчас на уроке «{$pageContext['lesson_title']}» курса «{$pageContext['course_title']}». Сфокусируйся на главной идее урока, выпиши 2-3 вывода и затем сделай задание маленькими шагами.",
            };
        }

        if (Str::contains($message, ['курс', 'course', 'сабақ', 'курсқа'])) {
            $course = Course::query()
                ->get()
                ->first(fn (Course $course) => count(array_intersect($user->interests ?? [], $course->tags ?? [])) > 0)
                ?? Course::query()->first();

            return match (app()->getLocale()) {
                'en' => $course ? "I would continue with \"{$course->title}\" first. It matches your interests and gives visible progress through short lessons." : 'Start with one short course this week and finish the first lesson today.',
                'kk' => $course ? "Алдымен \"{$course->title}\" курсын жалғастырған дұрыс. Ол қызығушылықтарыңа сай және қысқа сабақтар арқылы прогресс береді." : 'Осы аптада бір қысқа курсты таңдап, бүгін бірінші сабақты аяқта.',
                default => $course ? "Я бы сначала продолжил курс «{$course->title}». Он совпадает с твоими интересами и даёт понятный прогресс через короткие уроки." : 'Выбери один короткий курс на эту неделю и закрой первый урок сегодня.',
            };
        }

        if (Str::contains($message, ['дедлайн', 'deadline', 'мерзім'])) {
            $opportunity = $user->savedOpportunities()->orderBy('deadline')->first();

            return match (app()->getLocale()) {
                'en' => $opportunity ? "Your nearest saved deadline is \"{$opportunity->title}\" on {$opportunity->deadline->format('Y-m-d')}. Open it today and write the first draft of the application." : 'Save 2-3 opportunities from the catalog, then choose the closest deadline to work on first.',
                'kk' => $opportunity ? "Ең жақын сақталған дедлайн: \"{$opportunity->title}\" - {$opportunity->deadline->format('Y-m-d')}. Бүгін ашып, өтінімнің алғашқы нұсқасын жаз." : 'Каталогтан 2-3 мүмкіндік сақтап, ең жақын дедлайннан баста.',
                default => $opportunity ? "Ближайший сохранённый дедлайн: «{$opportunity->title}» — {$opportunity->deadline->format('Y-m-d')}. Сегодня открой его и набросай первый вариант заявки." : 'Сохрани 2-3 возможности из каталога и начни с той, где дедлайн ближе всего.',
            };
        }

        return match (app()->getLocale()) {
            'en' => 'Pick one small step for today: one lesson, one paragraph, or one saved opportunity. Momentum matters more than a perfect plan.',
            'kk' => 'Бүгінге бір шағын қадам таңда: бір сабақ, бір абзац немесе бір сақталған мүмкіндік. Ең маңыздысы - қозғалысты бастау.',
            default => 'Выбери один маленький шаг на сегодня: один урок, один абзац заявки или одну сохранённую возможность. Ритм важнее идеального плана.',
        };
    }
}
