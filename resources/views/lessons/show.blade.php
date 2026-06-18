<x-app-layout>
    <section class="py-8">
        <div class="mh-container">
            <div class="grid gap-8 lg:grid-cols-[320px_1fr]">
                <aside class="order-2 lg:order-1">
                    <div class="sticky top-24 overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-white/10 dark:bg-white/[0.04]">
                        <div class="border-b border-zinc-200 p-4 dark:border-white/10">
                            <a href="{{ route('courses.show', $course) }}" class="text-sm font-bold text-violet-600 dark:text-violet-300">← {{ $course->title }}</a>
                        </div>
                        <div class="max-h-[65vh] overflow-y-auto">
                            @foreach($course->lessons as $idx => $courseLesson)
                                <a href="{{ route('lessons.show', [$course, $courseLesson]) }}" class="flex items-center gap-3 border-b border-zinc-100 px-4 py-3 text-sm transition hover:bg-violet-50 dark:border-white/5 dark:hover:bg-white/10 {{ $courseLesson->id === $lesson->id ? 'bg-violet-50 text-violet-700 dark:bg-violet-500/10 dark:text-violet-200' : '' }}">
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full {{ in_array($courseLesson->id, $completedLessonIds, true) ? 'bg-emerald-500 text-white' : 'bg-zinc-100 text-zinc-500 dark:bg-white/10' }}">
                                        @if(in_array($courseLesson->id, $completedLessonIds, true))
                                            <i data-lucide="check" class="h-4 w-4"></i>
                                        @else
                                            {{ $idx + 1 }}
                                        @endif
                                    </span>
                                    <span class="truncate font-semibold">{{ $courseLesson->title }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </aside>

                <article class="order-1 lg:order-2">
                    <div class="mb-8">
                        <div class="flex flex-wrap items-center gap-3">
                            @if($lesson->is_free)
                                <span class="mh-badge">Открытый доступ</span>
                            @endif
                            @if($lesson->duration_minutes)
                                <span class="text-sm font-semibold text-zinc-500">{{ $lesson->duration_minutes }} мин</span>
                            @endif
                        </div>
                        <h1 class="mt-4 font-display text-4xl font-bold">{{ $lesson->title }}</h1>
                        @if($lesson->description)
                            <p class="mt-3 text-lg text-zinc-600 dark:text-zinc-400">{{ $lesson->description }}</p>
                        @endif

                        @if($linkedOpportunities->isNotEmpty())
                            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                                @foreach($linkedOpportunities as $link)
                                    @php
                                        $opportunity = $link['item'];
                                    @endphp
                                    <a href="{{ route('opportunities.show', $opportunity) }}" class="rounded-2xl border border-cyan-200 bg-cyan-50 p-4 text-cyan-950 transition hover:border-cyan-300 dark:border-cyan-400/20 dark:bg-cyan-500/10 dark:text-cyan-100">
                                        <div class="flex items-center justify-between gap-3">
                                            <span class="text-xs font-extrabold uppercase tracking-wide opacity-70">{{ __('messages.improves_readiness') }}</span>
                                            <span class="text-sm font-black">+{{ $link['impact'] }}%</span>
                                        </div>
                                        <div class="mt-2 font-bold">{{ $opportunity->title }}</div>
                                        <div class="mt-1 text-xs leading-5 opacity-80">{{ $link['reason'] }}</div>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="space-y-6">
                        @forelse($lesson->contents as $content)
                            <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-white/10 dark:bg-white/[0.04]">
                                @if($content->title)
                                    <div class="border-b border-zinc-200 px-6 py-4 dark:border-white/10">
                                        <h2 class="font-bold">{{ $content->title }}</h2>
                                    </div>
                                @endif

                                @switch($content->type)
                                    @case('youtube')
                                        @if($content->youtube_embed_url)
                                            <iframe src="{{ $content->youtube_embed_url }}" class="aspect-video w-full" allowfullscreen></iframe>
                                        @endif
                                        @break
                                    @case('code')
                                        <div class="relative">
                                            @if($content->code_language)
                                                <div class="absolute right-4 top-4 rounded-lg bg-white/10 px-3 py-1 text-xs font-bold text-zinc-300">{{ $content->code_language }}</div>
                                            @endif
                                            <pre class="overflow-x-auto bg-zinc-950 p-6 text-sm text-zinc-100"><code>{{ $content->body }}</code></pre>
                                        </div>
                                        @break
                                    @case('image')
                                        @if($content->file_path)
                                            @php
                                                $imageSrc = str_starts_with($content->file_path, 'http://') || str_starts_with($content->file_path, 'https://')
                                                    ? $content->file_path
                                                    : '/storage/'.ltrim($content->file_path, '/');
                                            @endphp
                                            <div class="p-6"><img src="{{ $imageSrc }}" alt="{{ $content->title }}" class="aspect-video w-full rounded-xl object-cover"></div>
                                        @endif
                                        @break
                                    @case('file')
                                        @if($content->file_path)
                                            <div class="p-6">
                                                <a href="/storage/{{ ltrim($content->file_path, '/') }}" download class="mh-button-secondary !rounded-xl">{{ $content->title ?? basename($content->file_path) }}</a>
                                            </div>
                                        @endif
                                        @break
                                    @default
                                        <div class="prose prose-zinc max-w-none p-6 dark:prose-invert">{!! $content->body !!}</div>
                                @endswitch
                            </section>
                        @empty
                            <section class="prose prose-zinc max-w-none rounded-2xl border border-zinc-200 bg-white p-6 dark:prose-invert dark:border-white/10 dark:bg-white/[0.04]">
                                {!! nl2br(e($lesson->content)) !!}
                            </section>
                        @endforelse
                    </div>

                    @if($lesson->quiz)
                        @php
                            $savedQuizAnswers = $quizProgress?->quiz_answers ?? [];
                            $savedQuizResult = $quizProgress?->quiz_score !== null && $quizProgress?->quiz_total !== null
                                ? ['score' => $quizProgress->quiz_score, 'total' => $quizProgress->quiz_total]
                                : session('quiz_result');
                        @endphp
                        <section id="quiz" class="mt-8 rounded-2xl border border-zinc-200 bg-white p-6 dark:border-white/10 dark:bg-white/[0.04]">
                            <h2 class="text-2xl font-bold">{{ __('messages.quiz') }}</h2>
                            <div
                                data-quiz-result
                                class="{{ $savedQuizResult ? '' : 'hidden' }} mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 dark:border-emerald-400/30 dark:bg-emerald-500/10 dark:text-emerald-100"
                            >
                                <span data-quiz-result-text>
                                    @if($savedQuizResult)
                                        {{ __('messages.quiz_result', $savedQuizResult) }}
                                    @endif
                                </span>
                            </div>
                            <form method="POST" action="{{ route('lessons.quiz.submit', $lesson) }}" class="mt-5 space-y-5" data-quiz-form>
                                @csrf
                                @foreach($lesson->quiz->questions as $questionIndex => $question)
                                    @php
                                        $savedAnswer = array_key_exists((string) $questionIndex, $savedQuizAnswers)
                                            ? (int) $savedQuizAnswers[(string) $questionIndex]
                                            : null;
                                        $correctIndex = (int) $question['correct_index'];
                                        $wasSubmitted = $savedAnswer !== null;
                                    @endphp
                                    <fieldset class="rounded-2xl bg-zinc-50 p-4 dark:bg-white/5" data-quiz-question="{{ $questionIndex }}">
                                        <legend class="font-semibold">{{ $question['question'] }}</legend>
                                        <div class="mt-3 space-y-2">
                                            @foreach($question['options'] as $optionIndex => $option)
                                                @php
                                                    $optionStateClass = '';
                                                    if ($wasSubmitted && $optionIndex === $correctIndex) {
                                                        $optionStateClass = 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-400/40 dark:bg-emerald-500/10 dark:text-emerald-100';
                                                    } elseif ($wasSubmitted && $optionIndex === $savedAnswer) {
                                                        $optionStateClass = 'border-rose-300 bg-rose-50 text-rose-900 dark:border-rose-400/40 dark:bg-rose-500/10 dark:text-rose-100';
                                                    }
                                                @endphp
                                                <label
                                                    class="flex items-center justify-between gap-3 rounded-xl border border-transparent px-3 py-2 text-sm transition hover:bg-white dark:hover:bg-white/10 {{ $optionStateClass }}"
                                                    data-quiz-option
                                                    data-question-index="{{ $questionIndex }}"
                                                    data-option-index="{{ $optionIndex }}"
                                                >
                                                    <span class="flex items-center gap-3">
                                                        <input type="radio" name="answers[{{ $questionIndex }}]" value="{{ $optionIndex }}" class="text-violet-600 focus:ring-violet-500" required @checked($savedAnswer === $optionIndex)>
                                                        <span>{{ $option }}</span>
                                                    </span>
                                                    <span class="text-xs font-extrabold" data-quiz-badge>
                                                        @if($wasSubmitted && $optionIndex === $correctIndex)
                                                            {{ __('messages.quiz_correct') }}
                                                        @elseif($wasSubmitted && $optionIndex === $savedAnswer)
                                                            {{ __('messages.quiz_your_answer') }}
                                                        @endif
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @endforeach
                                <div class="flex flex-wrap items-center gap-3">
                                    <button type="submit" class="mh-button-primary" data-quiz-submit>{{ __('messages.submit_quiz') }}</button>
                                    <span class="hidden text-sm font-semibold text-zinc-500" data-quiz-status></span>
                                </div>
                            </form>
                        </section>
                    @endif

                    @if($lesson->assignments->count())
                        @php
                            $assignmentGroups = [
                                'Практика урока' => $lesson->assignments->where('placement', '!=', 'homework'),
                                'Домашнее задание' => $lesson->assignments->where('placement', 'homework'),
                            ];
                        @endphp

                        @foreach($assignmentGroups as $groupTitle => $assignments)
                            @if($assignments->count())
                                <section class="mt-8">
                                    <h2 class="text-2xl font-bold">{{ $groupTitle }}</h2>
                                    <div class="mt-4 space-y-3">
                                        @foreach($assignments as $assignment)
                                            @php
                                                $submission = $assignment->submissions->first();
                                                $isPassed = $submission?->runner_status === 'passed';
                                            @endphp
                                            <div class="flex flex-col gap-4 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-white/10 dark:bg-white/[0.04] sm:flex-row sm:items-center sm:justify-between">
                                                <div>
                                                    <div class="flex flex-wrap gap-2">
                                                        <span class="mh-badge">{{ $assignment->type === 'code' ? 'Код' : 'Ответ' }}</span>
                                                        @if($assignment->type === 'code' && $assignment->code_language)
                                                            <span class="mh-badge !border-zinc-200 !bg-zinc-50 !text-zinc-700 dark:!border-white/10 dark:!bg-white/10 dark:!text-zinc-100">{{ strtoupper($assignment->code_language) }}</span>
                                                        @endif
                                                        @if($isPassed)
                                                            <span class="mh-badge !border-emerald-200 !bg-emerald-50 !text-emerald-700 dark:!border-emerald-400/30 dark:!bg-emerald-500/10 dark:!text-emerald-100">Зачтено</span>
                                                        @endif
                                                    </div>
                                                    <h3 class="mt-2 font-bold">{{ $assignment->title }}</h3>
                                                    <div class="mt-1 flex flex-wrap gap-3 text-sm text-zinc-500">
                                                        <span>{{ $assignment->max_score }} баллов</span>
                                                        @if($assignment->due_at)<span>до {{ $assignment->due_at->format('d.m.Y H:i') }}</span>@endif
                                                        @if($submission)
                                                            <span>{{ $submission->status === 'reviewed' ? 'Проверено' : 'Отправлено' }}</span>
                                                            @if($assignment->type === 'code')<span>{{ $submission->passed_tests }} / {{ $submission->total_tests }} тестов</span>@endif
                                                        @endif
                                                    </div>
                                                </div>
                                                <a href="{{ route('assignments.show', [$course, $lesson, $assignment]) }}" class="mh-button-primary !rounded-xl !py-2.5">{{ $submission ? 'Открыть ответ' : 'Открыть задание' }}</a>
                                            </div>
                                        @endforeach
                                    </div>
                                </section>
                            @endif
                        @endforeach
                    @endif

                    <div class="mt-8 flex flex-col gap-4 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-white/10 dark:bg-white/[0.04] sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            @if($prevLesson)
                                <a href="{{ route('lessons.show', [$course, $prevLesson]) }}" class="mh-button-secondary !rounded-xl !py-2.5">← Предыдущий</a>
                            @endif
                        </div>
                        <div class="flex flex-wrap gap-3">
                            @if($isEnrolled && !$isCompleted)
                                <form method="POST" action="{{ route('lessons.complete.scoped', [$course, $lesson]) }}">
                                    @csrf
                                    <button type="submit" class="mh-button-primary !rounded-xl !py-2.5">✓ Отметить как пройденный</button>
                                </form>
                            @elseif($isCompleted)
                                <span class="mh-badge !border-emerald-200 !bg-emerald-50 !text-emerald-700 dark:!border-emerald-400/30 dark:!bg-emerald-500/10 dark:!text-emerald-200">✓ Урок пройден</span>
                            @endif
                            @if($nextLesson)
                                <a href="{{ route('lessons.show', [$course, $nextLesson]) }}" class="mh-button-primary !rounded-xl !py-2.5">Следующий →</a>
                            @endif
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    @auth
        <script>
            window.mentoriaAiContext = {
                type: 'lesson',
                course_id: @js($course->id),
                lesson_id: @js($lesson->id),
                label: @js(__('messages.ai_lesson_context', ['lesson' => $lesson->title])),
            };
        </script>
    @endauth
    @if($lesson->quiz)
        <script>
            (() => {
                const form = document.querySelector('[data-quiz-form]');

                if (!form) {
                    return;
                }

                const resultBox = document.querySelector('[data-quiz-result]');
                const resultText = document.querySelector('[data-quiz-result-text]');
                const submitButton = form.querySelector('[data-quiz-submit]');
                const status = form.querySelector('[data-quiz-status]');
                const labels = {
                    checking: @js(__('messages.quiz_checking')),
                    saved: @js(__('messages.quiz_saved')),
                    error: @js(__('messages.quiz_error')),
                    correct: @js(__('messages.quiz_correct')),
                    yourAnswer: @js(__('messages.quiz_your_answer')),
                };
                const optionBaseClass = ['border-transparent'];
                const correctClass = ['border-emerald-300', 'bg-emerald-50', 'text-emerald-900', 'dark:border-emerald-400/40', 'dark:bg-emerald-500/10', 'dark:text-emerald-100'];
                const wrongClass = ['border-rose-300', 'bg-rose-50', 'text-rose-900', 'dark:border-rose-400/40', 'dark:bg-rose-500/10', 'dark:text-rose-100'];

                const resetOptionStyles = () => {
                    form.querySelectorAll('[data-quiz-option]').forEach((option) => {
                        option.classList.remove(...correctClass, ...wrongClass);
                        option.classList.add(...optionBaseClass);
                        option.querySelector('[data-quiz-badge]').textContent = '';
                    });
                };

                const markOption = (questionIndex, optionIndex, state, badge) => {
                    const option = form.querySelector(`[data-question-index="${questionIndex}"][data-option-index="${optionIndex}"]`);

                    if (!option) {
                        return;
                    }

                    option.classList.remove(...optionBaseClass);
                    option.classList.add(...(state === 'correct' ? correctClass : wrongClass));
                    option.querySelector('[data-quiz-badge]').textContent = badge;
                };

                form.addEventListener('submit', async (event) => {
                    event.preventDefault();

                    submitButton.disabled = true;
                    submitButton.classList.add('opacity-70');
                    status.textContent = labels.checking;
                    status.classList.remove('hidden', 'text-rose-600');
                    status.classList.add('text-zinc-500');

                    try {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: new FormData(form),
                        });

                        if (!response.ok) {
                            throw new Error('Quiz submit failed');
                        }

                        const payload = await response.json();
                        resetOptionStyles();

                        payload.questions.forEach((question) => {
                            markOption(question.index, question.correct_index, 'correct', labels.correct);

                            if (!question.is_correct && question.selected_index !== null) {
                                markOption(question.index, question.selected_index, 'wrong', labels.yourAnswer);
                            }
                        });

                        resultText.textContent = payload.result_text;
                        resultBox.classList.remove('hidden');
                        status.textContent = payload.message || labels.saved;
                    } catch (error) {
                        status.textContent = labels.error;
                        status.classList.remove('text-zinc-500');
                        status.classList.add('text-rose-600');
                    } finally {
                        submitButton.disabled = false;
                        submitButton.classList.remove('opacity-70');
                    }
                });
            })();
        </script>
    @endif
</x-app-layout>
