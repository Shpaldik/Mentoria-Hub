<x-app-layout>
    <section class="relative min-h-[720px] overflow-hidden border-b border-white/10">
        <img
            src="https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&w=2400&q=85"
            alt="Students studying together"
            class="absolute inset-0 h-full w-full object-cover"
        >
        <div class="absolute inset-0 bg-[#0a0a0f]/78"></div>
        <div class="absolute inset-0 bg-[linear-gradient(to_bottom,rgba(10,10,15,0.1),rgba(10,10,15,0.95))]"></div>

        <div class="mh-container relative flex min-h-[720px] items-center pb-32 pt-20 md:pb-36">
            <div class="max-w-4xl">
                <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-violet-300/30 bg-white/10 px-4 py-2 text-sm font-semibold text-violet-100 backdrop-blur">
                    <i data-lucide="sparkles" class="h-4 w-4"></i>
                    {{ __('messages.brand') }}
                </div>

                <h1 class="font-display text-5xl font-bold leading-tight tracking-normal text-white sm:text-6xl lg:text-7xl">
                    {{ __('messages.hero_title') }}
                </h1>
                <p class="mt-7 max-w-3xl text-lg leading-8 text-zinc-200 sm:text-xl">
                    {{ __('messages.hero_subtitle') }}
                </p>

                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('opportunities.index') }}" class="mh-button-primary">
                        <i data-lucide="search" class="h-5 w-5"></i>
                        {{ __('messages.find_opportunities') }}
                    </a>
                    <a href="{{ route('courses.index') }}" class="mh-button-secondary !border-white/20 !bg-white/10 !text-white hover:!border-violet-300">
                        <i data-lucide="play-circle" class="h-5 w-5"></i>
                        {{ __('messages.start_learning') }}
                    </a>
                    @guest
                        <a href="{{ route('register') }}" class="mh-button-secondary !border-white/20 !bg-white/10 !text-white hover:!border-violet-300">
                            <i data-lucide="user-plus" class="h-5 w-5"></i>
                            {{ __('messages.join_mentoria') }}
                        </a>
                    @endguest
                </div>
            </div>
        </div>
    </section>

    <section class="relative z-10 -mt-12 pb-20 md:-mt-20">
        <div class="mh-container">
            <div class="grid gap-4 md:grid-cols-3">
                <div class="rounded-2xl border border-violet-200 bg-white p-6 shadow-xl shadow-violet-950/10 dark:border-violet-300/20 dark:bg-zinc-950">
                    <div class="text-4xl font-bold text-violet-600 dark:text-violet-300">{{ $opportunityCount }}+</div>
                    <div class="mt-2 text-sm font-semibold text-zinc-700 dark:text-zinc-300">{{ __('messages.nav_opportunities') }}</div>
                </div>
                <div class="rounded-2xl border border-emerald-200 bg-white p-6 shadow-xl shadow-emerald-950/10 dark:border-emerald-300/20 dark:bg-zinc-950">
                    <div class="text-4xl font-bold text-emerald-600 dark:text-emerald-300">{{ $courseCount }}</div>
                    <div class="mt-2 text-sm font-semibold text-zinc-700 dark:text-zinc-300">{{ __('messages.nav_courses') }}</div>
                </div>
                <div class="rounded-2xl border border-cyan-200 bg-white p-6 shadow-xl shadow-cyan-950/10 dark:border-cyan-300/20 dark:bg-zinc-950">
                    <div class="text-4xl font-bold text-cyan-600 dark:text-cyan-300">3</div>
                    <div class="mt-2 text-sm font-semibold text-zinc-700 dark:text-zinc-300">{{ __('messages.feature_languages') }}</div>
                </div>
            </div>
        </div>
    </section>

    <section class="pb-16">
        <div class="mh-container">
            <div class="max-w-3xl">
                <h2 class="font-display text-4xl font-bold">{{ __('messages.features_title') }}</h2>
            </div>

            <div class="mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-4">
                @foreach([
                    ['icon' => 'compass', 'title' => __('messages.feature_catalog'), 'text' => __('messages.feature_catalog_text'), 'color' => 'text-violet-500'],
                    ['icon' => 'book-open-check', 'title' => __('messages.feature_courses'), 'text' => __('messages.feature_courses_text'), 'color' => 'text-emerald-500'],
                    ['icon' => 'bot', 'title' => __('messages.feature_ai'), 'text' => __('messages.feature_ai_text'), 'color' => 'text-cyan-500'],
                    ['icon' => 'languages', 'title' => __('messages.feature_languages'), 'text' => __('messages.feature_languages_text'), 'color' => 'text-amber-500'],
                ] as $feature)
                    <article class="mh-card">
                        <div class="{{ $feature['color'] }} mb-5">
                            <i data-lucide="{{ $feature['icon'] }}" class="h-8 w-8"></i>
                        </div>
                        <h3 class="text-lg font-bold">{{ $feature['title'] }}</h3>
                        <p class="mt-3 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ $feature['text'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="border-y border-zinc-200 bg-white py-16 dark:border-white/10 dark:bg-zinc-950/40">
        <div class="mh-container">
            <div class="grid gap-8 lg:grid-cols-[0.9fr_1.1fr] lg:items-start">
                <div>
                    <p class="text-sm font-bold uppercase tracking-[0.18em] text-violet-600 dark:text-violet-300">{{ __('messages.home_inside_kicker') }}</p>
                    <h2 class="mt-3 font-display text-4xl font-bold">{{ __('messages.home_inside_title') }}</h2>
                    <p class="mt-4 text-base leading-7 text-zinc-600 dark:text-zinc-400">{{ __('messages.home_inside_text') }}</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach([
                        ['icon' => 'user-round-cog', 'title' => __('messages.home_step_profile'), 'text' => __('messages.home_step_profile_text')],
                        ['icon' => 'bookmark-check', 'title' => __('messages.home_step_save'), 'text' => __('messages.home_step_save_text')],
                        ['icon' => 'terminal-square', 'title' => __('messages.home_step_practice'), 'text' => __('messages.home_step_practice_text')],
                        ['icon' => 'message-square-reply', 'title' => __('messages.home_step_feedback'), 'text' => __('messages.home_step_feedback_text')],
                    ] as $step)
                        <article class="rounded-lg border border-zinc-200 bg-zinc-50 p-5 dark:border-white/10 dark:bg-white/5">
                            <i data-lucide="{{ $step['icon'] }}" class="h-7 w-7 text-violet-600 dark:text-violet-300"></i>
                            <h3 class="mt-4 text-lg font-bold">{{ $step['title'] }}</h3>
                            <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ $step['text'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="py-20">
        <div class="mh-container">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-2xl">
                    <p class="text-sm font-bold uppercase tracking-[0.18em] text-emerald-600 dark:text-emerald-300">{{ __('messages.home_courses_kicker') }}</p>
                    <h2 class="mt-3 font-display text-4xl font-bold">{{ __('messages.courses_title') }}</h2>
                    <p class="mt-4 text-base leading-7 text-zinc-600 dark:text-zinc-400">{{ __('messages.home_courses_text') }}</p>
                </div>
                <a href="{{ route('courses.index') }}" class="mh-button-secondary w-fit">
                    <i data-lucide="library" class="h-5 w-5"></i>
                    {{ __('messages.home_open_courses') }}
                </a>
            </div>

            <div class="mt-10 grid items-stretch gap-5 lg:grid-cols-3">
                @forelse($featuredCourses as $course)
                    @php
                        $courseSummary = \Illuminate\Support\Str::of($course->description)
                            ->replace(['</p>', '<br>', '<br/>', '<br />'], ' ')
                            ->stripTags()
                            ->squish();
                    @endphp
                    <article class="mh-card flex h-full min-w-0 flex-col overflow-hidden !p-0">
                        <div class="aspect-[16/9] bg-zinc-100 dark:bg-zinc-900">
                            @if($course->cover_image_url)
                                <img src="{{ $course->cover_image_url }}" alt="{{ $course->title }}" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full items-center justify-center text-zinc-400">
                                    <i data-lucide="graduation-cap" class="h-12 w-12"></i>
                                </div>
                            @endif
                        </div>
                        <div class="flex min-h-[360px] flex-1 flex-col p-6">
                            <div class="flex flex-wrap gap-2 text-xs font-bold uppercase tracking-[0.12em] text-zinc-500 dark:text-zinc-400">
                                <span>{{ $course->difficulty_label }}</span>
                                <span>{{ $course->language }}</span>
                            </div>
                            <h3 class="mt-3 min-h-[3.5rem] text-xl font-bold leading-7">{{ $course->title }}</h3>
                            <p class="mt-3 line-clamp-3 min-h-[4.5rem] text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ $courseSummary }}</p>
                            <div class="mt-5 flex flex-wrap gap-3 text-sm font-semibold text-zinc-600 dark:text-zinc-300">
                                <span class="inline-flex items-center gap-1"><i data-lucide="book-open" class="h-4 w-4"></i>{{ $course->lessons_count }} {{ __('messages.lessons') }}</span>
                                <span class="inline-flex items-center gap-1"><i data-lucide="users" class="h-4 w-4"></i>{{ $course->enrollments_count }}</span>
                            </div>
                            <a href="{{ route('courses.show', $course) }}" class="mh-button-primary mt-auto w-full justify-center">
                                {{ __('messages.continue') }}
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="mh-card lg:col-span-3">{{ __('messages.empty_courses') }}</div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="border-y border-zinc-200 bg-zinc-50 py-20 dark:border-white/10 dark:bg-black/20">
        <div class="mh-container">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-2xl">
                    <p class="text-sm font-bold uppercase tracking-[0.18em] text-cyan-600 dark:text-cyan-300">{{ __('messages.home_opportunities_kicker') }}</p>
                    <h2 class="mt-3 font-display text-4xl font-bold">{{ __('messages.opportunities_title') }}</h2>
                    <p class="mt-4 text-base leading-7 text-zinc-600 dark:text-zinc-400">{{ __('messages.home_opportunities_text') }}</p>
                </div>
                <a href="{{ route('opportunities.index') }}" class="mh-button-secondary w-fit">
                    <i data-lucide="sparkles" class="h-5 w-5"></i>
                    {{ __('messages.home_open_opportunities') }}
                </a>
            </div>

            <div class="mt-10 grid items-stretch gap-5 lg:grid-cols-3">
                @forelse($featuredOpportunities as $opportunity)
                    <article class="mh-card flex h-full min-w-0 flex-col overflow-hidden !p-0">
                        <div class="aspect-[16/9] bg-zinc-100 dark:bg-zinc-900">
                            @if($opportunity->cover_image_url)
                                <img src="{{ $opportunity->cover_image_url }}" alt="{{ $opportunity->title }}" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full items-center justify-center text-zinc-400">
                                    <i data-lucide="sparkles" class="h-12 w-12"></i>
                                </div>
                            @endif
                        </div>
                        <div class="flex min-h-[360px] flex-1 flex-col p-6">
                            <div class="flex flex-wrap items-center gap-2 text-xs font-bold uppercase tracking-[0.12em] text-zinc-500 dark:text-zinc-400">
                                <span>{{ __('messages.categories.'.$opportunity->category) }}</span>
                                <span>{{ __('messages.formats.'.$opportunity->format) }}</span>
                            </div>
                            <h3 class="mt-4 min-h-[3.5rem] text-xl font-bold leading-7">{{ $opportunity->title }}</h3>
                            <p class="mt-3 line-clamp-3 min-h-[4.5rem] text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ $opportunity->description }}</p>
                            <div class="mt-5 space-y-2 text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                                <div class="flex items-center gap-2"><i data-lucide="calendar-days" class="h-4 w-4 text-cyan-500"></i>{{ __('messages.deadline') }}: {{ $opportunity->deadline->format('d.m.Y') }}</div>
                                <div class="flex items-center gap-2"><i data-lucide="school" class="h-4 w-4 text-cyan-500"></i>{{ __('messages.for_grades') }} {{ $opportunity->grade_min }}-{{ $opportunity->grade_max }}</div>
                            </div>
                            <div class="mt-5 flex min-h-[2.25rem] flex-wrap gap-2">
                                @foreach(array_slice($opportunity->tags ?? [], 0, 3) as $tag)
                                    <span class="rounded-full border border-cyan-200 px-3 py-1 text-xs font-semibold text-cyan-700 dark:border-cyan-300/30 dark:text-cyan-200">{{ $tag }}</span>
                                @endforeach
                            </div>
                            <a href="{{ route('opportunities.show', $opportunity) }}" class="mh-button-primary mt-auto w-full justify-center">
                                {{ __('messages.details') }}
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="mh-card lg:col-span-3">{{ __('messages.empty_saved') }}</div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="py-20">
        <div class="mh-container">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-2xl">
                    <p class="text-sm font-bold uppercase tracking-[0.18em] text-cyan-600 dark:text-cyan-300">{{ __('messages.opportunity_news_kicker') }}</p>
                    <h2 class="mt-3 font-display text-4xl font-bold">{{ __('messages.opportunity_news_title') }}</h2>
                    <p class="mt-4 text-base leading-7 text-zinc-600 dark:text-zinc-400">{{ __('messages.opportunity_news_subtitle') }}</p>
                </div>
            </div>

            <div class="mt-10 grid gap-5 lg:grid-cols-3">
                @forelse($newsItems as $news)
                    <a href="{{ $news['url'] }}" target="_blank" rel="noopener" class="group overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:border-cyan-300 dark:border-white/10 dark:bg-white/[0.04]">
                        <div class="aspect-[16/9] bg-zinc-100 dark:bg-zinc-900">
                            <img src="{{ $news['image_url'] }}" alt="{{ $news['title'] }}" class="h-full w-full object-cover">
                        </div>
                        <div class="p-5">
                            <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold uppercase tracking-[0.12em] text-cyan-700 dark:text-cyan-200">
                                <span>{{ $news['source'] }}</span>
                                @if($news['published_label'])
                                    <span>{{ $news['published_label'] }}</span>
                                @endif
                            </div>
                            <h3 class="mt-3 line-clamp-2 min-h-[3.5rem] text-lg font-black leading-7 group-hover:text-cyan-700 dark:group-hover:text-cyan-200">{{ $news['title'] }}</h3>
                            <p class="mt-3 line-clamp-3 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ $news['summary'] }}</p>
                        </div>
                    </a>
                @empty
                    <div class="mh-card lg:col-span-3">{{ __('messages.opportunity_news_empty') }}</div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="py-20">
        <div class="mh-container">
            <div class="grid gap-8 lg:grid-cols-[0.8fr_1.2fr]">
                <div>
                    <p class="text-sm font-bold uppercase tracking-[0.18em] text-amber-600 dark:text-amber-300">{{ __('messages.home_faq_kicker') }}</p>
                    <h2 class="mt-3 font-display text-4xl font-bold">{{ __('messages.home_faq_title') }}</h2>
                    <p class="mt-4 text-base leading-7 text-zinc-600 dark:text-zinc-400">{{ __('messages.home_faq_text') }}</p>
                </div>
                <div class="space-y-3">
                    @foreach(__('messages.home_faq_items') as $faq)
                        <details class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-white/5">
                            <summary class="cursor-pointer text-base font-bold">{{ $faq['question'] }}</summary>
                            <p class="mt-3 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ $faq['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
</x-app-layout>
