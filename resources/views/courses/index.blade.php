<x-app-layout>
    <section class="py-14 sm:py-20">
        <div class="mh-container">
            <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-3xl">
                    <span class="mh-badge">{{ __('messages.nav_courses') }}</span>
                    <h1 class="mt-5 font-display text-4xl font-bold sm:text-5xl">{{ __('messages.courses_title') }}</h1>
                    <p class="mt-4 text-lg leading-8 text-zinc-600 dark:text-zinc-400">{{ __('messages.courses_subtitle') }}</p>
                </div>

                <form method="GET" action="{{ route('courses.index') }}" class="grid gap-3 rounded-2xl border border-zinc-200 bg-white p-3 dark:border-white/10 dark:bg-white/[0.04] sm:grid-cols-2 lg:min-w-[720px] lg:grid-cols-[1fr_auto_auto_auto]">
                    <input name="search" value="{{ request('search') }}" placeholder="Поиск курсов..." class="mh-input !rounded-xl">
                    <select name="category" class="mh-input !rounded-xl" onchange="this.form.submit()">
                        <option value="">Все категории</option>
                        @foreach($categories as $category => $label)
                            <option value="{{ $category }}" @selected(request('category') === $category)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="difficulty" class="mh-input !rounded-xl" onchange="this.form.submit()">
                        <option value="">Все уровни</option>
                        <option value="beginner" @selected(request('difficulty') === 'beginner')>Начинающий</option>
                        <option value="intermediate" @selected(request('difficulty') === 'intermediate')>Средний</option>
                        <option value="advanced" @selected(request('difficulty') === 'advanced')>Продвинутый</option>
                    </select>
                    <button type="submit" class="mh-button-primary !rounded-xl !px-5">Найти</button>
                </form>
            </div>

            @if($courses->count())
                <div class="mt-10 grid gap-6 lg:grid-cols-3">
                    @foreach($courses as $course)
                        @php
                            $enrollment = $enrollments->get($course->id);
                            $courseSummary = \Illuminate\Support\Str::of($course->description)
                                ->replace(['</p>', '<br>', '<br/>', '<br />'], ' ')
                                ->stripTags()
                                ->squish();
                        @endphp
                        <article class="mh-card overflow-hidden !p-0">
                            <a href="{{ route('courses.show', $course) }}" class="block">
                                <div class="relative">
                                    <x-course-cover :course="$course" class="h-52 w-full" />
                                    <div class="absolute left-4 top-4 flex flex-wrap gap-2">
                                        <span class="mh-badge !border-white/20 !bg-black/35 !text-white backdrop-blur">{{ $course->difficulty_label }}</span>
                                        @if($course->language)
                                            <span class="mh-badge !border-white/20 !bg-black/35 !text-white backdrop-blur">{{ $course->language }}</span>
                                        @endif
                                    </div>
                                </div>
                            </a>

                            <div class="p-6">
                                <div class="flex items-center justify-between gap-3 text-xs font-semibold text-zinc-500">
                                    <span>{{ $course->lessons_count }} уроков</span>
                                    <span>{{ $course->enrollments_count }} студентов</span>
                                </div>
                                <h2 class="mt-4 text-2xl font-bold leading-tight">
                                    <a href="{{ route('courses.show', $course) }}" class="transition hover:text-violet-600">{{ $course->title }}</a>
                                </h2>
                                <p class="mt-3 line-clamp-3 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ $courseSummary }}</p>

                                @if($course->tags)
                                    <div class="mt-4 flex flex-wrap gap-2">
                                        @foreach(array_slice($course->tags, 0, 4) as $tag)
                                            <span class="mh-badge !border-zinc-200 !bg-zinc-50 !text-zinc-700 dark:!border-white/10 dark:!bg-white/10 dark:!text-zinc-100">{{ $tag }}</span>
                                        @endforeach
                                    </div>
                                @endif

                                @if($course->teacher)
                                    <div class="mt-4 flex items-center gap-2 text-sm font-semibold text-zinc-600 dark:text-zinc-300">
                                        <span class="grid h-8 w-8 place-items-center rounded-full bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-200">{{ \Illuminate\Support\Str::of($course->teacher->name)->substr(0, 1)->upper() }}</span>
                                        {{ $course->teacher->name }}
                                    </div>
                                @endif

                                @auth
                                    <div class="mt-5">
                                        <div class="mb-2 flex items-center justify-between text-xs font-semibold text-zinc-500">
                                            <span>{{ __('messages.progress') }}</span>
                                            <span>{{ $enrollment?->progress ?? 0 }}%</span>
                                        </div>
                                        <div class="h-2 rounded-full bg-zinc-200 dark:bg-white/10">
                                            <div class="h-2 rounded-full bg-violet-600" style="width: {{ $enrollment?->progress ?? 0 }}%"></div>
                                        </div>
                                    </div>
                                @endauth

                                <div class="mt-6 flex gap-3">
                                    <a href="{{ route('courses.show', $course) }}" class="mh-button-secondary flex-1 !py-2.5">
                                        {{ $enrollment ? __('messages.continue') : __('messages.details') }}
                                    </a>
                                    @auth
                                        @unless($enrollment)
                                            <form method="POST" action="{{ route('courses.enroll', $course) }}">
                                                @csrf
                                                <button type="submit" class="mh-button-primary !py-2.5">{{ __('messages.enroll') }}</button>
                                            </form>
                                        @endunless
                                    @endauth
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-10">
                    {{ $courses->withQueryString()->links() }}
                </div>
            @else
                <div class="mt-12 rounded-2xl border border-zinc-200 bg-white p-12 text-center dark:border-white/10 dark:bg-white/[0.04]">
                    <h2 class="text-2xl font-bold">Курсы не найдены</h2>
                    <p class="mt-2 text-zinc-600 dark:text-zinc-400">Попробуй изменить поиск или уровень сложности.</p>
                </div>
            @endif
        </div>
    </section>
</x-app-layout>
