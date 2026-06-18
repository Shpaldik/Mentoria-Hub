<x-app-layout>
    <section class="py-14 sm:py-20">
        <div class="mh-container">
            <div class="mb-10">
                <span class="mh-badge">{{ $user->grade }} {{ __('messages.grade') }}</span>
                <h1 class="mt-5 font-display text-4xl font-bold sm:text-5xl">{{ __('messages.dashboard_title') }}</h1>
                <p class="mt-4 text-lg leading-8 text-zinc-600 dark:text-zinc-400">{{ __('messages.dashboard_subtitle') }}</p>
            </div>

            @if($nextAction)
                <section class="mb-8 overflow-hidden rounded-3xl border border-emerald-200 bg-emerald-50 p-6 text-emerald-950 shadow-sm dark:border-emerald-400/20 dark:bg-emerald-500/10 dark:text-emerald-100">
                    <div class="grid gap-5 lg:grid-cols-[1fr_auto] lg:items-center">
                        <div>
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="rounded-full bg-white/70 px-3 py-1 text-xs font-extrabold uppercase tracking-wide text-emerald-700 dark:bg-white/10 dark:text-emerald-100">{{ __('messages.next_best_action') }}</span>
                                <span class="text-sm font-bold">{{ __('messages.match_and_readiness', ['match' => $nextAction['fit']['score'], 'readiness' => $nextAction['readiness']['score']]) }}</span>
                            </div>
                            <h2 class="mt-4 text-2xl font-black">{{ $nextAction['title'] }}</h2>
                            <p class="mt-2 max-w-3xl text-sm leading-6 opacity-80">{{ $nextAction['description'] }}</p>
                            <p class="mt-2 text-sm font-bold">{{ $nextAction['opportunity']->title }}</p>
                        </div>
                        @if($nextAction['method'] === 'POST')
                            <form method="POST" action="{{ $nextAction['url'] }}">
                                @csrf
                                <button type="submit" class="mh-button-primary !bg-emerald-600 hover:!bg-emerald-500">
                                    <i data-lucide="arrow-right" class="h-5 w-5"></i>
                                    {{ __('messages.start_now') }}
                                </button>
                            </form>
                        @else
                            <a href="{{ $nextAction['url'] }}" class="mh-button-primary !bg-emerald-600 hover:!bg-emerald-500">
                                <i data-lucide="arrow-right" class="h-5 w-5"></i>
                                {{ __('messages.start_now') }}
                            </a>
                        @endif
                    </div>
                </section>
            @endif

            <div class="grid gap-6 xl:grid-cols-[1fr_380px]">
                <div class="space-y-6">
                    <section class="mh-card">
                        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 class="text-2xl font-bold">{{ __('messages.roadmap_title') }}</h2>
                                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('messages.roadmap_subtitle') }}</p>
                            </div>
                            <a href="{{ route('calendar.saved') }}" class="mh-button-secondary !py-2">
                                <i data-lucide="calendar-plus" class="h-4 w-4"></i>
                                {{ __('messages.calendar_export') }}
                            </a>
                        </div>

                        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                            @forelse($roadmapSteps as $index => $step)
                                <a href="{{ $step['url'] }}" class="rounded-2xl border border-zinc-200 p-4 transition hover:border-violet-300 dark:border-white/10">
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-violet-600 text-sm font-bold text-white">{{ $index + 1 }}</span>
                                        <span class="text-xs font-bold uppercase text-zinc-500 dark:text-zinc-400">{{ $step['label'] }}</span>
                                    </div>
                                    <div class="mt-4 font-bold">{{ $step['title'] }}</div>
                                    <div class="mt-2 text-sm leading-6 text-zinc-500 dark:text-zinc-400">{{ $step['meta'] }}</div>
                                </a>
                            @empty
                                <p class="text-zinc-600 dark:text-zinc-400">{{ __('messages.roadmap_empty') }}</p>
                            @endforelse
                        </div>
                    </section>

                    <section class="mh-card">
                        <div class="mb-5 flex items-center justify-between gap-4">
                            <h2 class="text-2xl font-bold">{{ __('messages.my_courses') }}</h2>
                            <a href="{{ route('courses.index') }}" class="text-sm font-semibold text-violet-600">{{ __('messages.nav_courses') }}</a>
                        </div>

                        @forelse($enrollments as $enrollment)
                            <div class="border-t border-zinc-200 py-5 first:border-t-0 first:pt-0 dark:border-white/10">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <div class="font-bold">{{ $enrollment->course->title }}</div>
                                        <div class="mt-1 text-sm text-zinc-500">{{ $enrollment->course->lessons->count() }} {{ __('messages.lessons') }}</div>
                                    </div>
                                    <a href="{{ route('courses.show', $enrollment->course) }}" class="mh-button-secondary !py-2">{{ __('messages.continue') }}</a>
                                </div>
                                <div class="mt-4">
                                    <div class="mb-2 flex justify-between text-xs font-semibold text-zinc-500">
                                        <span>{{ __('messages.progress') }}</span>
                                        <span>{{ $enrollment->progress }}%</span>
                                    </div>
                                    <div class="h-2 rounded-full bg-zinc-200 dark:bg-white/10">
                                        <div class="h-2 rounded-full bg-violet-600" style="width: {{ $enrollment->progress }}%"></div>
                                    </div>
                                </div>
                                @if($enrollment->progress >= 100)
                                    <a href="{{ route('courses.certificate', $enrollment->course) }}" class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-emerald-600 dark:text-emerald-300">
                                        <i data-lucide="award" class="h-4 w-4"></i>
                                        {{ __('messages.open_certificate') }}
                                    </a>
                                @endif
                            </div>
                        @empty
                            <p class="text-zinc-600 dark:text-zinc-400">{{ __('messages.empty_courses') }}</p>
                        @endforelse
                    </section>

                    <section class="mh-card">
                        <div class="mb-5 flex items-center justify-between gap-4">
                            <h2 class="text-2xl font-bold">{{ __('messages.saved_opportunities') }}</h2>
                            <a href="{{ route('opportunities.index') }}" class="text-sm font-semibold text-violet-600">{{ __('messages.nav_opportunities') }}</a>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            @forelse($savedPipeline as $pipeline)
                                @php
                                    $opportunity = $pipeline['item'];
                                    $readiness = $pipeline['readiness'];
                                    $fit = $pipeline['fit'];
                                @endphp
                                <div class="rounded-2xl border border-zinc-200 p-4 transition hover:border-violet-300 dark:border-white/10">
                                    <div class="flex items-start justify-between gap-3">
                                        <span class="mh-badge">{{ __('messages.categories.'.$opportunity->category) }}</span>
                                        <span class="rounded-full bg-zinc-100 px-3 py-1 text-xs font-black text-zinc-700 dark:bg-white/10 dark:text-zinc-100">{{ $fit['score'] }}%</span>
                                    </div>
                                    <a href="{{ route('opportunities.show', $opportunity) }}" class="mt-4 block font-bold transition hover:text-violet-600">{{ $opportunity->title }}</a>
                                    <div class="mt-2 text-sm text-zinc-500">{{ __('messages.deadline') }}: {{ $opportunity->deadline->translatedFormat('d M Y') }}</div>
                                    <div class="mt-4">
                                        <div class="mb-2 flex justify-between text-xs font-semibold text-zinc-500">
                                            <span>{{ $readiness['status'] }}</span>
                                            <span>{{ $readiness['score'] }}%</span>
                                        </div>
                                        <div class="h-2 rounded-full bg-zinc-200 dark:bg-white/10">
                                            <div class="h-2 rounded-full bg-emerald-500" style="width: {{ $readiness['score'] }}%"></div>
                                        </div>
                                    </div>
                                    <div class="mt-4 flex flex-wrap gap-3">
                                        <a href="{{ route('opportunities.show', $opportunity) }}" class="text-sm font-bold text-violet-600 dark:text-violet-300">{{ __('messages.improve_readiness') }}</a>
                                        <a href="{{ route('opportunities.calendar', $opportunity) }}" class="inline-flex items-center gap-2 text-sm font-bold text-zinc-600 dark:text-zinc-300">
                                            <i data-lucide="calendar-plus" class="h-4 w-4"></i>
                                            {{ __('messages.add_to_calendar') }}
                                        </a>
                                    </div>
                                </div>
                            @empty
                                <p class="text-zinc-600 dark:text-zinc-400">{{ __('messages.empty_saved') }}</p>
                            @endforelse
                        </div>
                    </section>

                    @if($applications->isNotEmpty())
                        <section class="mh-card">
                            <h2 class="text-2xl font-bold">{{ __('messages.my_applications') }}</h2>
                            <div class="mt-5 grid gap-4 md:grid-cols-2">
                                @foreach($applications as $application)
                                    <a href="{{ route('opportunities.show', $application->opportunity) }}" class="rounded-2xl border border-zinc-200 p-4 transition hover:border-violet-300 dark:border-white/10">
                                        <div class="flex items-center justify-between gap-3">
                                            <span class="mh-badge">{{ __('messages.application_statuses.'.$application->status) }}</span>
                                            <span class="text-xs font-semibold text-zinc-500">{{ $application->submitted_at?->translatedFormat('d M') }}</span>
                                        </div>
                                        <div class="mt-4 font-bold">{{ $application->opportunity->title }}</div>
                                        <div class="mt-2 text-sm text-zinc-500">{{ __('messages.deadline') }}: {{ $application->opportunity->deadline->translatedFormat('d M Y') }}</div>
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @if($completedCertificates->isNotEmpty())
                        <section class="mh-card">
                            <h2 class="text-2xl font-bold">{{ __('messages.certificates_title') }}</h2>
                            <div class="mt-5 grid gap-4 md:grid-cols-2">
                                @foreach($completedCertificates as $enrollment)
                                    <a href="{{ route('courses.certificate', $enrollment->course) }}" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900 transition hover:border-emerald-400 dark:border-emerald-400/20 dark:bg-emerald-500/10 dark:text-emerald-100">
                                        <div class="flex items-center gap-3">
                                            <i data-lucide="award" class="h-5 w-5"></i>
                                            <span class="text-sm font-bold">{{ __('messages.certificate_ready') }}</span>
                                        </div>
                                        <div class="mt-3 font-bold">{{ $enrollment->course->title }}</div>
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @endif
                </div>

                <aside class="space-y-6">
                    <section class="mh-card">
                        <div class="flex items-start justify-between gap-4">
                            <h2 class="text-xl font-bold">{{ __('messages.calendar_title') }}</h2>
                            <a href="{{ route('calendar.saved') }}" class="text-sm font-semibold text-violet-600">{{ __('messages.ics') }}</a>
                        </div>
                        <div class="mt-5 space-y-4">
                            @forelse($calendarEvents as $event)
                                <a href="{{ $event['url'] }}" class="flex gap-3">
                                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-violet-50 text-sm font-bold text-violet-700 dark:bg-violet-500/10 dark:text-violet-200">{{ $event['date']->format('d') }}</span>
                                    <span>
                                        <span class="block text-xs font-bold uppercase text-zinc-400">{{ $event['type'] }}</span>
                                        <span class="block font-semibold">{{ $event['title'] }}</span>
                                        <span class="text-sm text-zinc-500">{{ $event['date']->translatedFormat('M Y') }} · {{ __('messages.days_left', ['days' => (int) $event['days_left']]) }}</span>
                                    </span>
                                </a>
                            @empty
                                <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('messages.empty_saved') }}</p>
                            @endforelse
                        </div>
                    </section>

                    <section class="mh-card">
                        <h2 class="text-xl font-bold">{{ __('messages.reminders_title') }}</h2>
                        <div class="mt-5 space-y-3">
                            @foreach([
                                ['icon' => 'mail', 'title' => __('messages.reminder_email'), 'text' => __('messages.reminder_email_text')],
                                ['icon' => 'send', 'title' => __('messages.reminder_telegram'), 'text' => __('messages.reminder_telegram_text')],
                                ['icon' => 'bell', 'title' => __('messages.reminder_calendar'), 'text' => __('messages.reminder_calendar_text')],
                            ] as $reminder)
                                <div class="rounded-2xl border border-zinc-200 p-4 dark:border-white/10">
                                    <div class="flex items-center gap-3">
                                        <i data-lucide="{{ $reminder['icon'] }}" class="h-5 w-5 text-violet-600 dark:text-violet-300"></i>
                                        <div class="font-bold">{{ $reminder['title'] }}</div>
                                    </div>
                                    <p class="mt-2 text-sm leading-6 text-zinc-500 dark:text-zinc-400">{{ $reminder['text'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <section class="mh-card">
                        <h2 class="text-xl font-bold">{{ __('messages.recommended_for_you') }}</h2>
                        <div class="mt-5 space-y-4">
                            @foreach($topMatches as $match)
                                @php
                                    $opportunity = $match['item'];
                                @endphp
                                <a href="{{ route('opportunities.show', $opportunity) }}" class="block rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-950 dark:border-emerald-400/20 dark:bg-emerald-500/10 dark:text-emerald-100">
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="text-xs font-extrabold uppercase tracking-wide opacity-70">Top match</div>
                                        <div class="text-lg font-black">{{ $match['fit']['score'] }}%</div>
                                    </div>
                                    <div class="mt-2 font-semibold">{{ $opportunity->title }}</div>
                                    <div class="mt-2 text-xs leading-5 opacity-80">{{ $match['fit']['reasons'][0] ?? $match['fit']['label'] }}</div>
                                </a>
                            @endforeach
                            @foreach($recommendedOpportunities as $recommendation)
                                @php
                                    $opportunity = $recommendation['item'];
                                @endphp
                                <a href="{{ route('opportunities.show', $opportunity) }}" class="block rounded-2xl bg-zinc-100 p-4 dark:bg-white/10">
                                    <div class="text-xs font-semibold text-violet-600 dark:text-violet-300">{{ __('messages.categories.'.$opportunity->category) }}</div>
                                    <div class="mt-1 font-semibold">{{ $opportunity->title }}</div>
                                    <div class="mt-2 text-xs leading-5 text-zinc-500 dark:text-zinc-400">{{ $recommendation['reason'] }}</div>
                                </a>
                            @endforeach
                            @foreach($recommendedCourses as $recommendation)
                                @php
                                    $course = $recommendation['item'];
                                @endphp
                                <a href="{{ route('courses.show', $course) }}" class="block rounded-2xl bg-zinc-100 p-4 dark:bg-white/10">
                                    <div class="text-xs font-semibold text-emerald-600 dark:text-emerald-300">{{ __('messages.nav_courses') }}</div>
                                    <div class="mt-1 font-semibold">{{ $course->title }}</div>
                                    <div class="mt-2 text-xs leading-5 text-zinc-500 dark:text-zinc-400">{{ $recommendation['reason'] }}</div>
                                </a>
                            @endforeach
                        </div>
                    </section>
                </aside>
            </div>
        </div>
    </section>
</x-app-layout>
