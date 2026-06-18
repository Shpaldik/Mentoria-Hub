<x-app-layout>
    <section class="py-10">
        <div class="mh-container max-w-6xl">
            <a href="{{ route('lessons.show', [$course, $lesson]) }}" class="text-sm font-bold text-violet-600 dark:text-violet-300">← Назад к уроку</a>

            <article class="mt-6 overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-white/10 dark:bg-white/[0.04]">
                <header class="border-b border-zinc-200 p-6 dark:border-white/10">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <div class="flex flex-wrap gap-2">
                                <span class="mh-badge">{{ $assignment->type === 'code' ? 'Кодовое задание' : 'Задание' }}</span>
                                <span class="mh-badge !border-sky-200 !bg-sky-50 !text-sky-700 dark:!border-sky-400/30 dark:!bg-sky-500/10 dark:!text-sky-100">
                                    {{ $assignment->placement === 'homework' ? 'Домашняя работа' : 'Практика урока' }}
                                </span>
                                @if($assignment->type === 'code')
                                    <span class="mh-badge !border-zinc-200 !bg-zinc-50 !text-zinc-700 dark:!border-white/10 dark:!bg-white/10 dark:!text-zinc-100">{{ strtoupper($assignment->code_language ?? 'python') }}</span>
                                @endif
                            </div>
                            <h1 class="mt-3 font-display text-3xl font-bold">{{ $assignment->title }}</h1>
                            <div class="mt-3 flex flex-wrap gap-3 text-sm font-semibold text-zinc-500">
                                <span>{{ $course->title }}</span>
                                <span>{{ $lesson->title }}</span>
                                <span>{{ $assignment->max_score }} баллов</span>
                                @if($assignment->attempts_limit)<span>{{ $assignment->attempts_limit }} попыток</span>@endif
                                @if($assignment->due_at)<span>до {{ $assignment->due_at->format('d.m.Y H:i') }}</span>@endif
                            </div>
                        </div>
                        @if($submission && $assignment->type === 'code')
                            <div class="rounded-2xl border border-zinc-200 bg-zinc-50 px-4 py-3 text-sm font-bold dark:border-white/10 dark:bg-white/5">
                                {{ $submission->passed_tests }} / {{ $submission->total_tests }} тестов
                                <span class="ml-2 text-emerald-600">{{ $submission->score }} / {{ $assignment->max_score }}</span>
                            </div>
                        @endif
                    </div>
                </header>

                @if($assignment->description)
                    <div class="prose prose-zinc max-w-none border-b border-zinc-200 p-6 dark:prose-invert dark:border-white/10">{!! $assignment->description !!}</div>
                @endif

                <div class="space-y-6 p-6">
                    @if($submission)
                        <div class="rounded-2xl border border-zinc-200 bg-zinc-50 p-4 text-sm dark:border-white/10 dark:bg-white/5">
                            <div class="flex flex-wrap gap-4">
                                <span class="font-bold">Статус: {{ $submission->status === 'reviewed' ? 'Проверено' : 'Отправлено' }}</span>
                                @if($submission->runner_status)
                                    <span class="{{ $submission->runner_status === 'passed' ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ $submission->runner_status === 'passed' ? 'Автотесты пройдены' : 'Автотесты не пройдены' }}
                                    </span>
                                @endif
                                @if($submission->submitted_at)<span>Отправлено: {{ $submission->submitted_at->format('d.m.Y H:i') }}</span>@endif
                                @if($submission->status === 'reviewed' && $submission->score !== null)<span class="text-emerald-600">Оценка: {{ $submission->score }} / {{ $assignment->max_score }}</span>@endif
                                @if($submission->attempts_count)<span>Попыток: {{ $submission->attempts_count }}</span>@endif
                            </div>
                            @if($submission->feedback)
                                <p class="mt-3"><strong>Комментарий:</strong> {{ $submission->feedback }}</p>
                            @endif
                        </div>
                    @endif

                    @if($assignment->type === 'code')
                        @php
                            $initialCode = old('code', $submission?->code ?? $assignment->starter_code ?? '');
                            $language = $assignment->code_language ?: 'python';
                        @endphp

                        @if($canSubmit)
                            <form
                                method="POST"
                                action="{{ route('assignments.submit', [$course, $lesson, $assignment]) }}"
                                class="space-y-5"
                                x-data="codeAssignment({
                                    runUrl: '{{ route('assignments.run', [$course, $lesson, $assignment]) }}',
                                    csrfToken: '{{ csrf_token() }}',
                                    language: @js($language),
                                    initialCode: @js($initialCode),
                                })"
                            >
                                @csrf
                                <input type="hidden" name="language" value="{{ $language }}">

                                <div>
                                    <div class="mb-2 flex flex-wrap items-center justify-between gap-3">
                                        <label class="mh-label">Редактор кода</label>
                                        <span class="text-xs font-bold uppercase tracking-wide text-zinc-500">{{ strtoupper($language) }}</span>
                                    </div>
                                    <textarea
                                        name="code"
                                        x-model="code"
                                        rows="18"
                                        spellcheck="false"
                                        class="w-full rounded-2xl border border-zinc-800 bg-zinc-950 p-4 font-mono text-sm leading-6 text-zinc-100 shadow-sm outline-none transition focus:border-violet-400 focus:ring-2 focus:ring-violet-400/40"
                                        required
                                    ></textarea>
                                    @error('code')
                                        <p class="mt-2 text-sm font-semibold text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="flex flex-wrap items-center gap-3">
                                    <button type="button" class="mh-button-secondary !rounded-xl" @click="runCode" :disabled="running">
                                        <i data-lucide="play" class="h-4 w-4"></i>
                                        <span x-text="running ? 'Запускаем...' : 'Запустить публичные тесты'"></span>
                                    </button>
                                    <button type="submit" class="mh-button-primary !rounded-xl">
                                        <i data-lucide="send" class="h-4 w-4"></i>
                                        Отправить на проверку
                                    </button>
                                </div>

                                <template x-if="error">
                                    <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-700 dark:border-rose-400/30 dark:bg-rose-500/10 dark:text-rose-100" x-text="error"></div>
                                </template>

                                <template x-if="result">
                                    <section class="rounded-2xl border border-zinc-200 bg-zinc-50 p-4 dark:border-white/10 dark:bg-white/5">
                                        <div class="flex flex-wrap items-center justify-between gap-3">
                                            <div>
                                                <h2 class="font-bold">Результат публичного запуска</h2>
                                                <p class="mt-1 text-sm text-zinc-500">
                                                    <span x-text="`${result.passed_tests} из ${result.total_tests} тестов`"></span>
                                                    <span x-show="result.execution_time_ms"> · <span x-text="`${result.execution_time_ms} ms`"></span></span>
                                                </p>
                                            </div>
                                            <span class="rounded-full border px-3 py-1 text-xs font-bold" :class="statusClass(result.status)" x-text="statusLabel(result.status)"></span>
                                        </div>

                                        <div class="mt-4 space-y-3">
                                            <template x-for="test in result.tests" :key="test.name">
                                                <div class="rounded-xl border border-zinc-200 bg-white p-4 text-sm dark:border-white/10 dark:bg-zinc-950/60">
                                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                                        <div class="font-bold" x-text="test.name"></div>
                                                        <span class="rounded-full border px-3 py-1 text-xs font-bold" :class="statusClass(test.status)" x-text="statusLabel(test.status)"></span>
                                                    </div>
                                                    <template x-if="!test.is_hidden">
                                                        <div class="mt-3 grid gap-3 md:grid-cols-3">
                                                            <div>
                                                                <div class="text-xs font-bold uppercase text-zinc-500">Input</div>
                                                                <pre class="mt-1 min-h-16 overflow-auto rounded-lg bg-zinc-950 p-3 text-xs text-zinc-100" x-text="test.input || '—'"></pre>
                                                            </div>
                                                            <div>
                                                                <div class="text-xs font-bold uppercase text-zinc-500">Expected</div>
                                                                <pre class="mt-1 min-h-16 overflow-auto rounded-lg bg-zinc-950 p-3 text-xs text-zinc-100" x-text="test.expected_output || '—'"></pre>
                                                            </div>
                                                            <div>
                                                                <div class="text-xs font-bold uppercase text-zinc-500">Output</div>
                                                                <pre class="mt-1 min-h-16 overflow-auto rounded-lg bg-zinc-950 p-3 text-xs text-zinc-100" x-text="test.actual_output || test.stderr || '—'"></pre>
                                                            </div>
                                                        </div>
                                                    </template>
                                                    <template x-if="test.is_hidden">
                                                        <p class="mt-3 text-sm font-semibold text-zinc-500">Скрытый тест: входные данные и ответ не показываются.</p>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </section>
                                </template>
                            </form>
                        @else
                            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-800 dark:border-amber-400/30 dark:bg-amber-500/10 dark:text-amber-100">
                                Вы смотрите кодовое задание как администратор или преподаватель. Отправка доступна студентам.
                            </div>
                        @endif

                        @if($submission?->testResults?->count())
                            <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-white/10 dark:bg-white/[0.04]">
                                <h2 class="text-lg font-bold">Последняя финальная проверка</h2>
                                <div class="mt-4 space-y-3">
                                    @foreach($submission->testResults as $result)
                                        @php
                                            $test = $result->test;
                                            $passed = $result->status === 'passed';
                                        @endphp
                                        <div class="rounded-xl border border-zinc-200 p-4 text-sm dark:border-white/10">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="font-bold">{{ $test?->name ?: 'Тест '.$loop->iteration }}{{ $test?->is_hidden ? ' · скрытый' : '' }}</div>
                                                <span class="rounded-full border px-3 py-1 text-xs font-bold {{ $passed ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-400/30 dark:bg-emerald-500/10 dark:text-emerald-100' : 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-400/30 dark:bg-rose-500/10 dark:text-rose-100' }}">
                                                    {{ $passed ? 'Пройден' : 'Не пройден' }}
                                                </span>
                                            </div>
                                            @if(! $test?->is_hidden)
                                                <div class="mt-3 grid gap-3 md:grid-cols-3">
                                                    <div>
                                                        <div class="text-xs font-bold uppercase text-zinc-500">Expected</div>
                                                        <pre class="mt-1 min-h-16 overflow-auto rounded-lg bg-zinc-950 p-3 text-xs text-zinc-100">{{ $result->expected_output ?: '—' }}</pre>
                                                    </div>
                                                    <div>
                                                        <div class="text-xs font-bold uppercase text-zinc-500">Output</div>
                                                        <pre class="mt-1 min-h-16 overflow-auto rounded-lg bg-zinc-950 p-3 text-xs text-zinc-100">{{ $result->actual_output ?: '—' }}</pre>
                                                    </div>
                                                    <div>
                                                        <div class="text-xs font-bold uppercase text-zinc-500">Errors</div>
                                                        <pre class="mt-1 min-h-16 overflow-auto rounded-lg bg-zinc-950 p-3 text-xs text-zinc-100">{{ $result->stderr ?: '—' }}</pre>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </section>
                        @endif
                    @elseif($canSubmit)
                        <form method="POST" action="{{ route('assignments.submit', [$course, $lesson, $assignment]) }}" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div>
                                <label class="mh-label">Текст ответа</label>
                                <textarea name="answer_text" rows="8" class="mh-input mt-2">{{ old('answer_text', $submission?->answer_text) }}</textarea>
                            </div>
                            <div>
                                <label class="mh-label">Файл</label>
                                <input type="file" name="attachment" class="mt-2 block w-full text-sm file:mr-4 file:rounded-xl file:border-0 file:bg-violet-600 file:px-4 file:py-2 file:text-sm file:font-bold file:text-white hover:file:bg-violet-500">
                                @if($submission?->attachment_path)
                                    <a href="/storage/{{ ltrim($submission->attachment_path, '/') }}" target="_blank" class="mt-2 inline-flex text-sm font-bold text-violet-600">Текущий файл</a>
                                @endif
                            </div>
                            <button type="submit" class="mh-button-primary !rounded-xl">{{ $submission ? 'Отправить повторно' : 'Отправить задание' }}</button>
                        </form>
                    @else
                        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-800 dark:border-amber-400/30 dark:bg-amber-500/10 dark:text-amber-100">
                            Вы смотрите задание как администратор или преподаватель. Отправка доступна студентам.
                        </div>
                    @endif
                </div>
            </article>
        </div>
    </section>
</x-app-layout>
