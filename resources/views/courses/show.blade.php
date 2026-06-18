<x-app-layout>
    <section class="relative overflow-hidden bg-zinc-950 py-14 text-white sm:py-20">
        <div class="absolute inset-0 opacity-45">
            <x-course-cover :course="$course" class="h-full w-full" />
        </div>
        <div class="absolute inset-0 bg-gradient-to-r from-zinc-950 via-zinc-950/92 to-zinc-950/50"></div>

        <div class="mh-container relative">
            <div class="grid gap-8 lg:grid-cols-[1fr_360px] lg:items-start">
                <div>
                    <div class="flex flex-wrap gap-2">
                        <span class="mh-badge !border-white/15 !bg-white/10 !text-white">{{ $course->difficulty_label }}</span>
                        <span class="mh-badge !border-white/15 !bg-white/10 !text-white">{{ $course->language }}</span>
                    </div>
                    <h1 class="mt-6 max-w-4xl font-display text-4xl font-bold sm:text-6xl">{{ $course->title }}</h1>
                    <div class="mt-5 flex flex-wrap gap-4 text-sm font-semibold text-zinc-300">
                        @if($course->teacher)
                            <span>{{ $course->teacher->name }}</span>
                        @endif
                        <span>{{ $course->lessons->count() }} уроков</span>
                        <span>{{ $course->enrollments_count }} студентов</span>
                    </div>
                    <div class="prose prose-invert mt-6 max-w-3xl text-zinc-200">
                        {!! $course->description !!}
                    </div>
                </div>

                <aside class="rounded-2xl border border-white/10 bg-white/10 p-5 shadow-glow backdrop-blur">
                    <x-course-cover :course="$course" class="aspect-video w-full rounded-xl" />

                    @if(!empty($course->materials))
                        <div class="mt-4 overflow-hidden rounded-xl border border-white/10">
                            <div class="bg-white/10 px-4 py-3 text-sm font-bold">Файлы курса</div>
                            <div class="divide-y divide-white/10">
                                @foreach($course->materials as $material)
                                    <a href="/storage/{{ ltrim($material, '/') }}" download class="block px-4 py-3 text-sm font-semibold text-zinc-200 hover:bg-white/10">{{ basename($material) }}</a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if(auth()->check())
                        @if($enrollment)
                            <div class="mt-5">
                                <div class="mb-2 flex items-center justify-between text-sm font-semibold text-zinc-300">
                                    <span>{{ __('messages.progress') }}</span>
                                    <span>{{ $progressPercent }}%</span>
                                </div>
                                <div class="h-3 rounded-full bg-white/10">
                                    <div class="h-3 rounded-full bg-violet-500" style="width: {{ $progressPercent }}%"></div>
                                </div>
                            </div>
                            @php
                                $nextLesson = $course->lessons
                                    ->first(fn ($lesson) => ! in_array($lesson->id, $completedLessonIds, true))
                                    ?? $course->lessons->first();
                            @endphp
                            @if($nextLesson)
                                <a href="{{ route('lessons.show', [$course, $nextLesson]) }}" class="mh-button-primary mt-5 w-full">
                                    {{ $progressPercent > 0 ? __('messages.continue') : 'Начать обучение' }}
                                </a>
                            @endif
                            @if($progressPercent >= 100)
                                <a href="{{ route('courses.certificate', $course) }}" class="mh-button-secondary mt-3 w-full">
                                    <i data-lucide="award" class="h-5 w-5"></i>
                                    {{ __('messages.open_certificate') }}
                                </a>
                            @endif
                        @else
                            <form method="POST" action="{{ route('courses.enroll', $course) }}" class="mt-5">
                                @csrf
                                <button type="submit" class="mh-button-primary w-full">{{ __('messages.enroll') }}</button>
                            </form>
                        @endif
                    @else
                        <a href="{{ route('register') }}" class="mh-button-primary mt-5 w-full">{{ __('messages.register') }}</a>
                    @endif
                </aside>
            </div>
        </div>
    </section>

    <section class="py-12">
        <div class="mh-container">
            @if($linkedOpportunities->isNotEmpty())
                <section class="mb-12 rounded-3xl border border-cyan-200 bg-cyan-50 p-6 text-cyan-950 dark:border-cyan-400/20 dark:bg-cyan-500/10 dark:text-cyan-100">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <div class="text-xs font-extrabold uppercase tracking-wide opacity-70">{{ __('messages.course_opportunity_bridge') }}</div>
                            <h2 class="mt-2 text-2xl font-black">{{ __('messages.course_opportunity_title') }}</h2>
                            <p class="mt-2 max-w-3xl text-sm leading-6 opacity-80">{{ __('messages.course_opportunity_text') }}</p>
                        </div>
                    </div>

                    <div class="mt-5 grid gap-4 md:grid-cols-3">
                        @foreach($linkedOpportunities as $link)
                            @php
                                $opportunity = $link['item'];
                            @endphp
                            <a href="{{ route('opportunities.show', $opportunity) }}" class="rounded-2xl border border-white/60 bg-white/70 p-4 transition hover:-translate-y-0.5 hover:border-cyan-300 dark:border-white/10 dark:bg-white/10">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-extrabold uppercase opacity-70">{{ __('messages.readiness_boost', ['percent' => $link['impact']]) }}</span>
                                    <span class="rounded-full bg-cyan-100 px-2.5 py-1 text-xs font-black text-cyan-800 dark:bg-white/10 dark:text-cyan-100">{{ __('messages.fit_score_short', ['percent' => $link['fit']['score']]) }}</span>
                                </div>
                                <h3 class="mt-3 font-bold">{{ $opportunity->title }}</h3>
                                <p class="mt-2 text-xs leading-5 opacity-80">{{ $link['reason'] }}</p>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            <h2 class="font-display text-3xl font-bold">Содержание курса</h2>

            @if($course->lessons->count())
                @php
                    $moduleOrder = $course->modules->pluck('order', 'id');
                    $sortedLessons = $course->lessons->sortBy(function ($lesson) use ($moduleOrder) {
                        $groupOrder = $lesson->module_id ? ($moduleOrder[$lesson->module_id] ?? 99999) : 99999;
                        return sprintf('%05d-%05d', $groupOrder, $lesson->order);
                    })->values();
                    $currentModuleId = '__none__';
                @endphp

                <div class="mt-8 space-y-3">
                    @foreach($sortedLessons as $index => $lesson)
                        @if($lesson->module_id !== $currentModuleId)
                            @php
                                $currentModuleId = $lesson->module_id;
                                $module = $lesson->module;
                            @endphp
                            <div class="px-1 pt-5">
                                <h3 class="text-sm font-bold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ $module ? $module->title : 'Дополнительные уроки' }}</h3>
                                @if($module && $module->description)
                                    <p class="mt-1 text-sm text-zinc-500">{{ $module->description }}</p>
                                @endif
                            </div>
                        @endif

                        @php
                            $isCompleted = in_array($lesson->id, $completedLessonIds, true);
                            $user = auth()->user();
                            $isOpen = $enrollment || $lesson->is_free || ($user && $user->hasRole(['teacher', 'admin']));
                        @endphp
                        <div class="rounded-2xl border border-zinc-200 bg-white transition hover:border-violet-300 dark:border-white/10 dark:bg-white/[0.04]">
                            <a
                                href="{{ $isOpen ? route('lessons.show', [$course, $lesson]) : '#' }}"
                                class="flex items-center gap-4 p-5 {{ $isOpen ? '' : 'cursor-not-allowed opacity-75' }}"
                                @if(! $isOpen) aria-disabled="true" onclick="return false;" @endif
                            >
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full {{ $isCompleted ? 'bg-emerald-500 text-white' : 'bg-zinc-100 text-zinc-600 dark:bg-white/10 dark:text-zinc-300' }}">
                                    @if($isCompleted)
                                        <i data-lucide="check" class="h-5 w-5"></i>
                                    @else
                                        {{ $index + 1 }}
                                    @endif
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h4 class="font-bold">{{ $lesson->title }}</h4>
                                    @if($lesson->description)
                                        <p class="mt-1 line-clamp-1 text-sm text-zinc-500">{{ $lesson->description }}</p>
                                    @endif
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    @if($lesson->is_free)
                                        <span class="mh-badge">Открытый</span>
                                    @endif
                                    @if($lesson->duration_minutes)
                                        <span class="text-sm font-semibold text-zinc-500">{{ $lesson->duration_minutes }} мин</span>
                                    @endif
                                    @unless($isOpen)
                                        <i data-lucide="lock" class="h-5 w-5 text-zinc-400"></i>
                                    @endunless
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-8 rounded-2xl border border-zinc-200 bg-white p-10 text-center dark:border-white/10 dark:bg-white/[0.04]">
                    <p class="text-zinc-600 dark:text-zinc-400">Уроки скоро появятся.</p>
                </div>
            @endif

            @php
                $stickerOptions = [
                    'rocket' => '🚀',
                    'sparkles' => '✨',
                    'clap' => '👏',
                    'lightbulb' => '💡',
                    'heart' => '💜',
                ];
            @endphp

            <section id="reviews" class="mt-14">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 class="font-display text-3xl font-bold">{{ __('messages.course_reviews') }}</h2>
                        <p class="mt-2 max-w-2xl text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('messages.course_reviews_subtitle') }}</p>
                    </div>
                    @if($averageRating)
                        <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-black text-amber-900 dark:border-amber-400/20 dark:bg-amber-500/10 dark:text-amber-100">
                            {{ __('messages.average_rating') }}: {{ number_format($averageRating, 1) }}/5
                        </div>
                    @endif
                </div>

                @auth
                    <form method="POST" action="{{ route('courses.reviews.store', $course) }}" class="mt-6 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-white/10 dark:bg-white/[0.04]">
                        @csrf
                        <div class="grid gap-5 lg:grid-cols-[180px_1fr]">
                            <div>
                                <label for="rating" class="mh-label">{{ __('messages.rating') }}</label>
                                <select id="rating" name="rating" class="mh-input mt-2">
                                    @foreach([5, 4, 3, 2, 1] as $rating)
                                        <option value="{{ $rating }}">{{ str_repeat('★', $rating) }} {{ $rating }}/5</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="review_body" class="mh-label">{{ __('messages.add_review') }}</label>
                                <textarea id="review_body" name="body" rows="3" required maxlength="1200" class="mh-input mt-2" placeholder="{{ __('messages.review_body_placeholder') }}">{{ old('body') }}</textarea>
                            </div>
                        </div>
                        <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex flex-wrap gap-2">
                                @foreach($stickerOptions as $value => $emoji)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="sticker" value="{{ $value }}" class="peer sr-only">
                                        <span class="grid h-10 w-10 place-items-center rounded-full border border-zinc-200 bg-zinc-50 text-xl transition peer-checked:border-violet-500 peer-checked:bg-violet-50 dark:border-white/10 dark:bg-white/5 dark:peer-checked:bg-violet-500/20">{{ $emoji }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <button type="submit" class="mh-button-primary">{{ __('messages.publish_review') }}</button>
                        </div>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="mh-button-secondary mt-6">{{ __('messages.login_to_comment') }}</a>
                @endauth

                <div class="mt-6 space-y-4">
                    @forelse($courseReviews as $review)
                        <article class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-white/10 dark:bg-white/[0.04]">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <div class="font-bold">{{ $review->user->name }}</div>
                                    <div class="mt-1 text-xs font-semibold text-zinc-500">{{ $review->created_at->translatedFormat('d M Y H:i') }}</div>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if($review->sticker && isset($stickerOptions[$review->sticker]))
                                        <span class="text-2xl">{{ $stickerOptions[$review->sticker] }}</span>
                                    @endif
                                    <span class="rounded-full bg-amber-50 px-3 py-1 text-sm font-black text-amber-800 dark:bg-amber-500/10 dark:text-amber-100">{{ str_repeat('★', $review->rating ?? 0) }}</span>
                                </div>
                            </div>
                            <p class="mt-4 leading-7 text-zinc-700 dark:text-zinc-200">{{ $review->body }}</p>

                            @if($review->replies->isNotEmpty())
                                <div class="mt-5 space-y-3 border-l-2 border-violet-200 pl-4 dark:border-violet-400/30">
                                    @foreach($review->replies as $reply)
                                        <div class="rounded-2xl bg-violet-50 p-4 dark:bg-violet-500/10">
                                            <div class="flex items-center justify-between gap-3">
                                                <div class="text-sm font-black">{{ __('messages.admin_reply') }} · {{ $reply->user->name }}</div>
                                                @if($reply->sticker && isset($stickerOptions[$reply->sticker]))
                                                    <span class="text-xl">{{ $stickerOptions[$reply->sticker] }}</span>
                                                @endif
                                            </div>
                                            <p class="mt-2 text-sm leading-6 text-zinc-700 dark:text-zinc-200">{{ $reply->body }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @auth
                                @if(auth()->user()->hasRole(['admin', 'teacher']))
                                    <form method="POST" action="{{ route('courses.reviews.store', $course) }}" class="mt-5 flex flex-col gap-3 sm:flex-row">
                                        @csrf
                                        <input type="hidden" name="parent_id" value="{{ $review->id }}">
                                        <input name="body" required maxlength="1200" class="mh-input" placeholder="{{ __('messages.reply_placeholder') }}">
                                        <button type="submit" class="mh-button-secondary shrink-0">{{ __('messages.publish_reply') }}</button>
                                    </form>
                                @endif
                            @endauth
                        </article>
                    @empty
                        <div class="rounded-2xl border border-dashed border-zinc-300 p-8 text-center text-zinc-500 dark:border-white/10">{{ __('messages.no_reviews_yet') }}</div>
                    @endforelse
                </div>
            </section>
        </div>
    </section>
</x-app-layout>
