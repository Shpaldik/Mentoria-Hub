<x-app-layout>
    @php
        $toneClasses = [
            'strong' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-400/30 dark:bg-emerald-500/10 dark:text-emerald-100',
            'good' => 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-400/30 dark:bg-amber-500/10 dark:text-amber-100',
            'low' => 'border-rose-200 bg-rose-50 text-rose-900 dark:border-rose-400/30 dark:bg-rose-500/10 dark:text-rose-100',
            'neutral' => 'border-zinc-200 bg-zinc-100 text-zinc-800 dark:border-white/10 dark:bg-white/10 dark:text-zinc-100',
        ];
        $fitClasses = $toneClasses[$fit['tone']] ?? $toneClasses['neutral'];
        $readinessClasses = $toneClasses[$readiness['tone']] ?? $toneClasses['neutral'];
    @endphp

    <section class="py-14 sm:py-20">
        <div class="mh-container">
            <div class="grid gap-8 lg:grid-cols-[1fr_360px]">
                <article class="mh-card">
                    @if($opportunity->cover_image_url)
                        <div class="-mx-6 -mt-6 mb-6 overflow-hidden rounded-t-2xl">
                            <img src="{{ $opportunity->cover_image_url }}" alt="{{ $opportunity->title }}" class="aspect-[16/9] w-full object-cover">
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center gap-3">
                        <span class="mh-badge">{{ __('messages.categories.'.$opportunity->category) }}</span>
                        <span class="rounded-full bg-zinc-100 px-3 py-1 text-xs font-semibold text-zinc-600 dark:bg-white/10 dark:text-zinc-300">{{ __('messages.formats.'.$opportunity->format) }}</span>
                    </div>

                    <h1 class="mt-6 font-display text-4xl font-bold sm:text-5xl">{{ $opportunity->title }}</h1>
                    <p class="mt-5 text-lg leading-8 text-zinc-600 dark:text-zinc-400">{{ $opportunity->description }}</p>

                    <div class="mt-8 grid gap-4 lg:grid-cols-[0.85fr_1.15fr]">
                        <div class="rounded-2xl border p-5 {{ $fitClasses }}">
                            <div class="text-xs font-extrabold uppercase tracking-wide opacity-70">{{ __('messages.mentoria_fit_score') }}</div>
                            <div class="mt-3 flex items-end justify-between gap-4">
                                <div>
                                    <div class="text-4xl font-black">{{ $fit['score'] }}%</div>
                                    <div class="mt-1 text-sm font-bold">{{ $fit['label'] }}</div>
                                </div>
                                <i data-lucide="target" class="h-9 w-9 opacity-70"></i>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-zinc-200 bg-zinc-50 p-5 dark:border-white/10 dark:bg-white/5">
                            <div class="text-sm font-bold">Почему это подходит</div>
                            <div class="mt-3 space-y-2">
                                @foreach($fit['reasons'] as $reason)
                                    <div class="flex gap-2 text-sm leading-6 text-zinc-700 dark:text-zinc-200">
                                        <i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500"></i>
                                        <span>{{ $reason }}</span>
                                    </div>
                                @endforeach
                                @foreach($fit['gaps'] as $gap)
                                    <div class="flex gap-2 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                                        <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0 text-amber-500"></i>
                                        <span>{{ $gap }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="mt-8 grid gap-4 sm:grid-cols-3">
                        <div class="rounded-2xl bg-zinc-100 p-4 dark:bg-white/10">
                            <div class="text-xs font-semibold uppercase text-zinc-500">{{ __('messages.deadline') }}</div>
                            <div class="mt-2 font-bold">{{ $opportunity->deadline->translatedFormat('d M Y') }}</div>
                        </div>
                        <div class="rounded-2xl bg-zinc-100 p-4 dark:bg-white/10">
                            <div class="text-xs font-semibold uppercase text-zinc-500">{{ __('messages.grade') }}</div>
                            <div class="mt-2 font-bold">{{ $opportunity->grade_min }}-{{ $opportunity->grade_max }}</div>
                        </div>
                        <div class="rounded-2xl bg-zinc-100 p-4 dark:bg-white/10">
                            <div class="text-xs font-semibold uppercase text-zinc-500">{{ __('messages.format') }}</div>
                            <div class="mt-2 font-bold">{{ __('messages.formats.'.$opportunity->format) }}</div>
                        </div>
                    </div>

                    <div class="mt-8">
                        <h2 class="text-xl font-bold">{{ __('messages.requirements') }}</h2>
                        <p class="mt-3 leading-7 text-zinc-600 dark:text-zinc-400">{{ $opportunity->requirements }}</p>
                    </div>

                    <div class="mt-8 flex flex-wrap gap-2">
                        @foreach($opportunity->tags ?? [] as $tag)
                            <span class="rounded-full border border-zinc-200 px-3 py-1 text-xs font-semibold dark:border-white/10">{{ $tag }}</span>
                        @endforeach
                    </div>
                </article>

                <aside class="space-y-4">
                    @auth
                        <div class="rounded-2xl border p-5 {{ $readinessClasses }}">
                            <div class="flex items-center justify-between gap-4">
                                <div>
                                    <div class="text-xs font-extrabold uppercase tracking-wide opacity-70">{{ __('messages.application_readiness') }}</div>
                                    <div class="mt-1 text-sm font-bold">{{ $readiness['status'] }}</div>
                                </div>
                                <div class="text-3xl font-black">{{ $readiness['score'] }}%</div>
                            </div>
                            <div class="mt-4 h-2 rounded-full bg-black/10 dark:bg-white/10">
                                <div class="h-2 rounded-full bg-current" style="width: {{ $readiness['score'] }}%"></div>
                            </div>
                        </div>

                        <div class="mh-card !p-5">
                            <h2 class="text-lg font-bold">{{ __('messages.readiness_checklist') }}</h2>
                            <div class="mt-4 space-y-3">
                                @foreach($readiness['steps'] as $step)
                                    <div class="flex gap-3">
                                        <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full {{ $step['complete'] ? 'bg-emerald-500 text-white' : 'bg-zinc-100 text-zinc-400 dark:bg-white/10' }}">
                                            @if($step['complete'])
                                                <i data-lucide="check" class="h-4 w-4"></i>
                                            @else
                                                <i data-lucide="circle" class="h-3 w-3"></i>
                                            @endif
                                        </span>
                                        <span>
                                            <span class="block text-sm font-bold">{{ $step['label'] }}</span>
                                            <span class="mt-0.5 block text-xs leading-5 text-zinc-500 dark:text-zinc-400">{{ $step['hint'] }}</span>
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        @if($readiness['recommended_course'])
                            <div class="rounded-2xl border border-cyan-200 bg-cyan-50 p-5 text-cyan-950 dark:border-cyan-400/20 dark:bg-cyan-500/10 dark:text-cyan-100">
                                <div class="flex items-center gap-2 text-sm font-extrabold uppercase tracking-wide opacity-70">
                                    <i data-lucide="book-open-check" class="h-4 w-4"></i>
                                    {{ __('messages.recommended_prep') }}
                                </div>
                                <div class="mt-3 font-bold">{{ $readiness['recommended_course']->title }}</div>
                                @if($readiness['recommended_lesson'])
                                    <p class="mt-1 text-sm leading-6 opacity-80">{{ __('messages.next_lesson') }}: {{ $readiness['recommended_lesson']->title }}</p>
                                @endif
                            </div>
                        @endif
                    @endauth

                    @auth
                        @if($application)
                            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-500/10 dark:text-emerald-100">
                                <div class="flex items-center gap-3">
                                    <i data-lucide="send-check" class="h-5 w-5"></i>
                                    <div class="font-bold">{{ __('messages.application_status') }}: {{ __('messages.application_statuses.'.$application->status) }}</div>
                                </div>
                                <p class="mt-2 text-sm leading-6">{{ __('messages.application_submitted_at') }} {{ $application->submitted_at?->translatedFormat('d M Y H:i') }}</p>
                                <a href="{{ route('opportunities.apply', $opportunity) }}" class="mt-4 inline-flex text-sm font-bold text-emerald-700 underline dark:text-emerald-200">
                                    {{ __('messages.view_application') }}
                                </a>
                            </div>
                        @else
                            <a href="{{ route('opportunities.apply', $opportunity) }}" class="mh-button-primary w-full">
                                <i data-lucide="send" class="h-5 w-5"></i>
                                {{ __('messages.apply') }}
                            </a>
                        @endif

                        <form method="POST" action="{{ route('opportunities.toggle-save', $opportunity) }}">
                            @csrf
                            <button type="submit" class="mh-button-secondary w-full">
                                <span>{{ $isSaved ? '★' : '☆' }}</span>
                                {{ $isSaved ? __('messages.saved') : __('messages.save') }}
                            </button>
                        </form>

                        @if($readiness['next_action'])
                            @if($readiness['next_action']['method'] === 'POST')
                                <form method="POST" action="{{ $readiness['next_action']['url'] }}">
                                    @csrf
                                    <button type="submit" class="mh-button-primary w-full">
                                        <i data-lucide="{{ $readiness['next_action']['icon'] }}" class="h-5 w-5"></i>
                                        {{ $readiness['next_action']['label'] }}
                                    </button>
                                </form>
                            @else
                                <a href="{{ $readiness['next_action']['url'] }}" class="mh-button-primary w-full">
                                    <i data-lucide="{{ $readiness['next_action']['icon'] }}" class="h-5 w-5"></i>
                                    {{ $readiness['next_action']['label'] }}
                                </a>
                            @endif
                        @endif

                        <button type="button" class="mh-button-secondary w-full" onclick="window.dispatchEvent(new CustomEvent('open-ai-coach', { detail: { context: window.mentoriaAiContext, message: 'Как мне улучшить заявку на эту возможность и что сделать сегодня?' } }))">
                            <i data-lucide="sparkles" class="h-5 w-5"></i>
                            {{ __('messages.ai_improve_application') }}
                        </button>

                        <button type="button" class="mh-button-secondary w-full" onclick="window.dispatchEvent(new CustomEvent('open-ai-coach', { detail: { context: window.mentoriaAiContext, message: 'Сгенерируй черновик мотивационного ответа для этой заявки.' } }))">
                            <i data-lucide="file-pen-line" class="h-5 w-5"></i>
                            {{ __('messages.ai_motivation_draft') }}
                        </button>
                    @else
                        <a href="{{ route('login') }}" class="mh-button-primary w-full">
                            <i data-lucide="log-in" class="h-5 w-5"></i>
                            {{ __('messages.login_to_apply') }}
                        </a>
                    @endauth

                    <a href="{{ $opportunity->apply_link }}" target="_blank" rel="noopener" class="mh-button-secondary w-full">
                        <i data-lucide="external-link" class="h-5 w-5"></i>
                        {{ __('messages.official_page') }}
                    </a>
                </aside>
            </div>
        </div>
    </section>

    @php
        $stickerOptions = [
            'rocket' => '🚀',
            'sparkles' => '✨',
            'clap' => '👏',
            'lightbulb' => '💡',
            'heart' => '💜',
        ];
    @endphp

    <section id="comments" class="pb-14">
        <div class="mh-container">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="font-display text-3xl font-bold">{{ __('messages.opportunity_comments') }}</h2>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('messages.opportunity_comments_subtitle') }}</p>
                </div>
            </div>

            @auth
                <form method="POST" action="{{ route('opportunities.comments.store', $opportunity) }}" class="mt-6 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-white/10 dark:bg-white/[0.04]">
                    @csrf
                    <label for="comment_body" class="mh-label">{{ __('messages.add_comment') }}</label>
                    <textarea id="comment_body" name="body" rows="3" required maxlength="1200" class="mh-input mt-2" placeholder="{{ __('messages.comment_body_placeholder') }}">{{ old('body') }}</textarea>
                    <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-wrap gap-2">
                            @foreach($stickerOptions as $value => $emoji)
                                <label class="cursor-pointer">
                                    <input type="radio" name="sticker" value="{{ $value }}" class="peer sr-only">
                                    <span class="grid h-10 w-10 place-items-center rounded-full border border-zinc-200 bg-zinc-50 text-xl transition peer-checked:border-violet-500 peer-checked:bg-violet-50 dark:border-white/10 dark:bg-white/5 dark:peer-checked:bg-violet-500/20">{{ $emoji }}</span>
                                </label>
                            @endforeach
                        </div>
                        <button type="submit" class="mh-button-primary">{{ __('messages.publish_comment') }}</button>
                    </div>
                </form>
            @else
                <a href="{{ route('login') }}" class="mh-button-secondary mt-6">{{ __('messages.login_to_comment') }}</a>
            @endauth

            <div class="mt-6 space-y-4">
                @forelse($opportunityComments as $comment)
                    <article class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-white/10 dark:bg-white/[0.04]">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="font-bold">{{ $comment->user->name }}</div>
                                <div class="mt-1 text-xs font-semibold text-zinc-500">{{ $comment->created_at->translatedFormat('d M Y H:i') }}</div>
                            </div>
                            @if($comment->sticker && isset($stickerOptions[$comment->sticker]))
                                <span class="text-2xl">{{ $stickerOptions[$comment->sticker] }}</span>
                            @endif
                        </div>
                        <p class="mt-4 leading-7 text-zinc-700 dark:text-zinc-200">{{ $comment->body }}</p>

                        @if($comment->replies->isNotEmpty())
                            <div class="mt-5 space-y-3 border-l-2 border-violet-200 pl-4 dark:border-violet-400/30">
                                @foreach($comment->replies as $reply)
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
                                <form method="POST" action="{{ route('opportunities.comments.store', $opportunity) }}" class="mt-5 flex flex-col gap-3 sm:flex-row">
                                    @csrf
                                    <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                                    <input name="body" required maxlength="1200" class="mh-input" placeholder="{{ __('messages.reply_placeholder') }}">
                                    <button type="submit" class="mh-button-secondary shrink-0">{{ __('messages.publish_reply') }}</button>
                                </form>
                            @endif
                        @endauth
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-zinc-300 p-8 text-center text-zinc-500 dark:border-white/10">{{ __('messages.no_comments_yet') }}</div>
                @endforelse
            </div>
        </div>
    </section>

    @auth
        <script>
            window.mentoriaAiContext = {
                type: 'opportunity',
                opportunity_id: @js($opportunity->id),
                label: @js(__('messages.ai_opportunity_context', ['opportunity' => $opportunity->title])),
            };
        </script>
    @endauth
</x-app-layout>
