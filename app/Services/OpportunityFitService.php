<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Opportunity;
use App\Models\OpportunityApplication;
use App\Models\User;
use Illuminate\Support\Collection;

class OpportunityFitService
{
    /**
     * @return array{score:int,label:string,tone:string,reasons:array<int,string>,gaps:array<int,string>,matched_tags:array<int,string>,days_left:int|null}
     */
    public function analyzeOpportunity(Opportunity $opportunity, ?User $user): array
    {
        $profileTags = $this->profileTags($user);
        $opportunityTags = $this->normalizedTags($opportunity);
        $matchedTags = array_values(array_intersect($profileTags, $opportunityTags));
        $daysLeft = now()->startOfDay()->diffInDays($opportunity->deadline, false);

        if (! $user) {
            return [
                'score' => 56,
                'label' => $this->text('Заполни профиль', 'Complete profile', 'Профильді толтыр'),
                'tone' => 'neutral',
                'reasons' => [
                    $this->text('После регистрации Mentoria покажет личную оценку совпадения.', 'After registration, Mentoria will show a personal match score.', 'Тіркелгеннен кейін Mentoria жеке сәйкестік ұпайын көрсетеді.'),
                ],
                'gaps' => [
                    $this->text('Нужны класс, интересы, предметы и цели ученика.', 'Grade, interests, subjects, and goals are needed.', 'Оқушының сыныбы, қызығушылықтары, пәндері және мақсаттары қажет.'),
                ],
                'matched_tags' => [],
                'days_left' => $daysLeft,
            ];
        }

        $gradeFits = $user->grade
            && $user->grade >= $opportunity->grade_min
            && $user->grade <= $opportunity->grade_max;
        $categoryFits = in_array($this->normalize($opportunity->category), $profileTags, true);
        $tagRatio = count($opportunityTags) > 0 ? count($matchedTags) / count($opportunityTags) : 0;

        $score = 18;
        $score += $gradeFits ? 25 : 0;
        $score += min(35, (int) round($tagRatio * 35));
        $score += $categoryFits ? 10 : 0;
        $score += $daysLeft >= 21 ? 12 : ($daysLeft >= 10 ? 9 : ($daysLeft >= 0 ? 5 : 0));
        $score += 8; // MVP assumes all formats are available unless the student later adds preferences.
        $score = max(28, min(98, $score));

        $reasons = [];
        $gaps = [];

        if ($gradeFits) {
            $reasons[] = $this->text(
                "Твой класс {$user->grade} подходит под требования {$opportunity->grade_min}-{$opportunity->grade_max}.",
                "Your grade {$user->grade} fits the {$opportunity->grade_min}-{$opportunity->grade_max} requirement.",
                "{$user->grade}-сынып {$opportunity->grade_min}-{$opportunity->grade_max} талабына сәйкес келеді.",
            );
        } else {
            $gaps[] = $this->text(
                "Проверь класс: требуется {$opportunity->grade_min}-{$opportunity->grade_max}.",
                "Check the grade requirement: {$opportunity->grade_min}-{$opportunity->grade_max}.",
                "Сынып талабын тексер: {$opportunity->grade_min}-{$opportunity->grade_max} қажет.",
            );
        }

        if ($matchedTags !== []) {
            $reasons[] = $this->text(
                'Совпадает с интересами: '.implode(' + ', array_slice($matchedTags, 0, 3)).'.',
                'Matches interests: '.implode(' + ', array_slice($matchedTags, 0, 3)).'.',
                'Қызығушылықтармен сәйкес келеді: '.implode(' + ', array_slice($matchedTags, 0, 3)).'.',
            );
        } else {
            $gaps[] = $this->text(
                'В профиле пока нет интересов, которые напрямую совпадают с этой возможностью.',
                'Your profile has no direct interest match for this opportunity yet.',
                'Профильде бұл мүмкіндікпен тікелей сәйкес келетін қызығушылықтар әлі жоқ.',
            );
        }

        if ($daysLeft >= 0) {
            $reasons[] = $this->text(
                "До дедлайна {$daysLeft} дн., можно успеть подготовить заявку.",
                "{$daysLeft} days until the deadline, enough time to prepare an application.",
                "Дедлайнға {$daysLeft} күн қалды, өтінімді дайындауға уақыт бар.",
            );
        } else {
            $gaps[] = $this->text('Дедлайн уже прошёл.', 'The deadline has already passed.', 'Дедлайн өтіп кетті.');
        }

        if ($matchedTags === []) {
            $gaps[] = $this->text('Добавь релевантный курс или проект, чтобы усилить заявку.', 'Add a relevant course or project to strengthen the application.', 'Өтінімді күшейту үшін сәйкес курс немесе жоба қос.');
        }

        return [
            'score' => $score,
            'label' => $this->fitLabel($score),
            'tone' => $this->tone($score),
            'reasons' => array_slice($reasons, 0, 4),
            'gaps' => array_slice($gaps, 0, 3),
            'matched_tags' => $matchedTags,
            'days_left' => $daysLeft,
        ];
    }

    /**
     * @return array{score:int,status:string,tone:string,steps:array<int,array<string,mixed>>,next_action:array<string,mixed>|null,recommended_course:?Course,recommended_lesson:?Lesson}
     */
    public function readiness(Opportunity $opportunity, ?User $user, ?OpportunityApplication $application = null): array
    {
        $fit = $this->analyzeOpportunity($opportunity, $user);
        $application ??= $user
            ? $user->opportunityApplications()->where('opportunity_id', $opportunity->id)->first()
            : null;
        $saved = $user
            ? $user->savedOpportunities()->where('opportunity_id', $opportunity->id)->exists()
            : false;
        $recommendedCourse = $user ? $this->recommendedCourse($opportunity, $user) : null;
        $recommendedLesson = $user && $recommendedCourse
            ? $this->nextLessonForCourse($recommendedCourse, $user)
            : null;
        $courseProgress = $user && $recommendedCourse
            ? (int) ($user->enrollments()->where('course_id', $recommendedCourse->id)->value('progress') ?? 0)
            : 0;

        $steps = [
            [
                'label' => $this->text('Профиль совпадает с требованиями', 'Profile matches requirements', 'Профиль талаптарға сәйкес келеді'),
                'complete' => $fit['score'] >= 70,
                'points' => $fit['score'] >= 70 ? 20 : 8,
                'hint' => $fit['reasons'][0] ?? $this->text('Заполни класс, интересы, предметы и цели.', 'Add grade, interests, subjects, and goals.', 'Сыныпты, қызығушылықтарды, пәндерді және мақсаттарды толтыр.'),
            ],
            [
                'label' => $this->text('Возможность сохранена в pipeline', 'Opportunity saved to pipeline', 'Мүмкіндік дайындық тізіміне сақталды'),
                'complete' => $saved,
                'points' => $saved ? 10 : 0,
                'hint' => $saved
                    ? $this->text('Дедлайн виден в личном кабинете и календаре.', 'The deadline is visible in the dashboard and calendar.', 'Дедлайн жеке кабинетте және күнтізбеде көрінеді.')
                    : $this->text('Сохрани, чтобы Mentoria отслеживала дедлайн.', 'Save it so Mentoria can track the deadline.', 'Mentoria дедлайнды бақылауы үшін сақта.'),
            ],
            [
                'label' => $this->text('Пройден релевантный урок', 'Relevant lesson completed', 'Сәйкес сабақ аяқталды'),
                'complete' => $courseProgress > 0,
                'points' => min(25, (int) round($courseProgress * 0.25)),
                'hint' => $recommendedCourse
                    ? $this->text("Курс: {$recommendedCourse->title}.", "Course: {$recommendedCourse->title}.", "Курс: {$recommendedCourse->title}.")
                    : $this->text('Подходящий курс появится после выбора интересов.', 'A matching course appears after interests are selected.', 'Қызығушылықтарды таңдағаннан кейін сәйкес курс пайда болады.'),
            ],
            [
                'label' => $this->text('Мотивационный ответ готов', 'Motivation answer ready', 'Мотивациялық жауап дайын'),
                'complete' => filled($application?->motivation),
                'points' => filled($application?->motivation) ? 20 : 0,
                'hint' => $this->text('AI Coach может помочь собрать первый черновик.', 'AI Coach can help create the first draft.', 'AI Coach алғашқы черновик жасауға көмектеседі.'),
            ],
            [
                'label' => $this->text('Портфолио или проект приложен', 'Portfolio or project attached', 'Портфолио немесе жоба қосылды'),
                'complete' => filled($application?->portfolio_link),
                'points' => filled($application?->portfolio_link) ? 15 : 0,
                'hint' => $this->text('Ссылка на проект повышает доверие к заявке.', 'A project link makes the application stronger.', 'Жоба сілтемесі өтінімді күшейтеді.'),
            ],
            [
                'label' => $this->text('Заявка отправлена', 'Application submitted', 'Өтінім жіберілді'),
                'complete' => filled($application?->submitted_at),
                'points' => filled($application?->submitted_at) ? 10 : 0,
                'hint' => $this->text('Статус будет виден ученику и администратору.', 'The status is visible to the student and admin.', 'Статус оқушыға және әкімшіге көрінеді.'),
            ],
        ];

        $score = min(100, array_sum(array_column($steps, 'points')));

        return [
            'score' => $score,
            'status' => $this->readinessStatus($score, $application, $saved),
            'tone' => $this->tone($score),
            'steps' => $steps,
            'next_action' => $this->nextReadinessAction($opportunity, $saved, $application, $recommendedCourse, $recommendedLesson),
            'recommended_course' => $recommendedCourse,
            'recommended_lesson' => $recommendedLesson,
        ];
    }

    /**
     * @return Collection<int, array{item:Opportunity,fit:array<string,mixed>,readiness:array<string,mixed>|null}>
     */
    public function topMatches(?User $user, int $limit = 4): Collection
    {
        return Opportunity::query()
            ->whereDate('deadline', '>=', now())
            ->orderBy('deadline')
            ->get()
            ->map(fn (Opportunity $opportunity) => [
                'item' => $opportunity,
                'fit' => $this->analyzeOpportunity($opportunity, $user),
                'readiness' => $user ? $this->readiness($opportunity, $user) : null,
            ])
            ->sortByDesc(fn (array $match) => $match['fit']['score'])
            ->take($limit)
            ->values();
    }

    /**
     * @return Collection<int, array{item:Opportunity,fit:array<string,mixed>,impact:int,reason:string}>
     */
    public function courseOpportunityLinks(Course $course, ?User $user, int $limit = 3): Collection
    {
        $courseTags = $this->normalizedTags($course);

        return Opportunity::query()
            ->whereDate('deadline', '>=', now())
            ->orderBy('deadline')
            ->get()
            ->map(function (Opportunity $opportunity) use ($course, $courseTags, $user) {
                $matches = array_intersect($courseTags, $this->normalizedTags($opportunity));
                $impact = min(25, 8 + (count($matches) * 7));

                return [
                    'item' => $opportunity,
                    'fit' => $this->analyzeOpportunity($opportunity, $user),
                    'impact' => $impact,
                    'reason' => $matches !== []
                        ? $this->text(
                            "Курс усиливает заявку через: ".implode(' + ', array_slice($matches, 0, 3)).'.',
                            "This course strengthens the application through: ".implode(' + ', array_slice($matches, 0, 3)).'.',
                            "Курс өтінімді мына бағыттар арқылы күшейтеді: ".implode(' + ', array_slice($matches, 0, 3)).'.',
                        )
                        : $this->text("Курс {$course->title} добавляет учебный прогресс к портфолио.", "{$course->title} adds learning progress to the portfolio.", "{$course->title} курсы портфолиоға оқу прогресін қосады."),
                ];
            })
            ->filter(fn (array $link) => $link['impact'] > 8 || $link['fit']['score'] >= 70)
            ->sortByDesc(fn (array $link) => $link['impact'] + $link['fit']['score'])
            ->take($limit)
            ->values();
    }

    public function dashboardNextAction(User $user): ?array
    {
        $saved = $user->savedOpportunities()
            ->whereDate('deadline', '>=', now())
            ->orderBy('deadline')
            ->get();

        $target = $saved->first() ?? $this->topMatches($user, 1)->first()['item'] ?? null;

        if (! $target) {
            return null;
        }

        $readiness = $this->readiness($target, $user);
        $action = $readiness['next_action'];

        return [
            'opportunity' => $target,
            'fit' => $this->analyzeOpportunity($target, $user),
            'readiness' => $readiness,
            'title' => $action['label'] ?? $this->text('Открыть возможность', 'Open opportunity', 'Мүмкіндікті ашу'),
            'url' => $action['url'] ?? route('opportunities.show', $target),
            'method' => $action['method'] ?? 'GET',
            'description' => $this->text(
                "Это приблизит заявку на «{$target->title}» к готовности.",
                "This moves the application for \"{$target->title}\" closer to ready.",
                "Бұл «{$target->title}» өтінімін дайындыққа жақындатады.",
            ),
        ];
    }

    public function recommendedCourse(Opportunity $opportunity, User $user): ?Course
    {
        $opportunityTags = $this->normalizedTags($opportunity);

        return Course::query()
            ->where('is_published', true)
            ->with('lessons')
            ->get()
            ->sortByDesc(fn (Course $course) => count(array_intersect($opportunityTags, $this->normalizedTags($course))))
            ->first(fn (Course $course) => count(array_intersect($opportunityTags, $this->normalizedTags($course))) > 0)
            ?? Course::query()->where('is_published', true)->first();
    }

    private function nextLessonForCourse(Course $course, User $user): ?Lesson
    {
        $course->loadMissing(['lessons' => fn ($query) => $query->orderBy('order')]);
        $completedIds = LessonProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('lesson_id', $course->lessons->pluck('id'))
            ->where('completed', true)
            ->pluck('lesson_id')
            ->all();

        return $course->lessons->first(fn (Lesson $lesson) => ! in_array($lesson->id, $completedIds, true))
            ?? $course->lessons->first();
    }

    private function nextReadinessAction(Opportunity $opportunity, bool $saved, ?OpportunityApplication $application, ?Course $course, ?Lesson $lesson): ?array
    {
        if (! $saved) {
            return [
                'label' => $this->text('Сохранить и отслеживать', 'Save and track', 'Сақтау және бақылау'),
                'method' => 'POST',
                'url' => route('opportunities.toggle-save', $opportunity),
                'icon' => 'star',
            ];
        }

        if ($course && $lesson) {
            $isEnrolled = auth()->check()
                ? Enrollment::query()->where('user_id', auth()->id())->where('course_id', $course->id)->exists()
                : false;

            return [
                'label' => $isEnrolled
                    ? $this->text('Пройти рекомендованный урок', 'Take recommended lesson', 'Ұсынылған сабақты өту')
                    : $this->text('Открыть рекомендованный курс', 'Open recommended course', 'Ұсынылған курсты ашу'),
                'method' => 'GET',
                'url' => $isEnrolled ? route('lessons.show', [$course, $lesson]) : route('courses.show', $course),
                'icon' => $isEnrolled ? 'play-circle' : 'book-open-check',
            ];
        }

        if (! filled($application?->motivation)) {
            return [
                'label' => $this->text('Подготовить черновик заявки', 'Prepare application draft', 'Өтінім черновигін дайындау'),
                'method' => 'GET',
                'url' => route('opportunities.apply', $opportunity),
                'icon' => 'file-pen-line',
            ];
        }

        return [
            'label' => filled($application?->submitted_at)
                ? $this->text('Посмотреть статус заявки', 'View application status', 'Өтінім статусын көру')
                : $this->text('Отправить заявку', 'Submit application', 'Өтінімді жіберу'),
            'method' => 'GET',
            'url' => route('opportunities.apply', $opportunity),
            'icon' => 'send',
        ];
    }

    private function readinessStatus(int $score, ?OpportunityApplication $application, bool $saved): string
    {
        if (filled($application?->submitted_at)) {
            return $this->text('Отправлена', 'Submitted', 'Жіберілді');
        }

        if ($score >= 80) {
            return $this->text('Готово к подаче', 'Ready to apply', 'Жіберуге дайын');
        }

        if ($saved || $score >= 45) {
            return $this->text('В подготовке', 'Preparing', 'Дайындалуда');
        }

        return $this->text('Pipeline сохранен', 'Saved pipeline', 'Дайындық тізімі сақталды');
    }

    private function fitLabel(int $score): string
    {
        return match (true) {
            $score >= 85 => $this->text('Сильное совпадение', 'Strong match', 'Күшті сәйкестік'),
            $score >= 65 => $this->text('Хорошее совпадение', 'Good match', 'Жақсы сәйкестік'),
            default => $this->text('Стоит изучить внимательно', 'Explore carefully', 'Мұқият қарау керек'),
        };
    }

    private function tone(int $score): string
    {
        return match (true) {
            $score >= 85 => 'strong',
            $score >= 65 => 'good',
            $score >= 45 => 'neutral',
            default => 'low',
        };
    }

    /**
     * @return array<int,string>
     */
    private function profileTags(?User $user): array
    {
        if (! $user) {
            return [];
        }

        return collect($user->interests ?? [])
            ->merge($user->subjects ?? [])
            ->merge($user->goals ?? [])
            ->map(fn ($tag) => $this->normalize((string) $tag))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<int,string>
     */
    private function normalizedTags(Opportunity|Course $model): array
    {
        $tags = $model->tags ?? [];

        if ($model instanceof Opportunity) {
            $tags[] = $model->category;
        }

        return collect($tags)
            ->map(fn ($tag) => $this->normalize((string) $tag))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function normalize(string $value): string
    {
        return str($value)->lower()->replace(['_', '-'], ' ')->squish()->toString();
    }

    private function text(string $ru, string $en, ?string $kk = null): string
    {
        return match (app()->getLocale()) {
            'en' => $en,
            'kk' => $kk ?? $ru,
            default => $ru,
        };
    }
}
