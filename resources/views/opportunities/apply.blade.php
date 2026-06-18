<x-app-layout>
    @php
        $toneClasses = [
            'strong' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-400/30 dark:bg-emerald-500/10 dark:text-emerald-100',
            'good' => 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-400/30 dark:bg-amber-500/10 dark:text-amber-100',
            'low' => 'border-rose-200 bg-rose-50 text-rose-900 dark:border-rose-400/30 dark:bg-rose-500/10 dark:text-rose-100',
            'neutral' => 'border-zinc-200 bg-zinc-100 text-zinc-800 dark:border-white/10 dark:bg-white/10 dark:text-zinc-100',
        ];
        $readinessClasses = $toneClasses[$readiness['tone']] ?? $toneClasses['neutral'];
    @endphp

    <section class="py-14 sm:py-20">
        <div class="mh-container max-w-5xl">
            <div class="mb-8">
                <a href="{{ route('opportunities.show', $opportunity) }}" class="text-sm font-bold text-violet-600 dark:text-violet-300">{{ __('messages.nav_opportunities') }}</a>
                <h1 class="mt-4 font-display text-4xl font-bold sm:text-5xl">{{ __('messages.application_title') }}</h1>
                <p class="mt-4 max-w-3xl text-lg leading-8 text-zinc-600 dark:text-zinc-400">{{ $opportunity->title }}</p>
            </div>

            <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
                <form method="POST" action="{{ route('opportunities.apply.submit', $opportunity) }}" class="mh-card space-y-6">
                    @csrf

                    <div>
                        <label for="motivation" class="mh-label">{{ __('messages.application_motivation') }}</label>
                        <textarea id="motivation" name="motivation" rows="7" class="mh-input mt-2" required>{{ old('motivation', $application?->motivation) }}</textarea>
                        <x-input-error :messages="$errors->get('motivation')" class="mt-2" />
                    </div>

                    <div>
                        <label for="experience" class="mh-label">{{ __('messages.application_experience') }}</label>
                        <textarea id="experience" name="experience" rows="5" class="mh-input mt-2">{{ old('experience', $application?->experience) }}</textarea>
                        <x-input-error :messages="$errors->get('experience')" class="mt-2" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="portfolio_link" class="mh-label">{{ __('messages.application_portfolio') }}</label>
                            <input id="portfolio_link" name="portfolio_link" value="{{ old('portfolio_link', $application?->portfolio_link) }}" class="mh-input mt-2" placeholder="https://...">
                            <x-input-error :messages="$errors->get('portfolio_link')" class="mt-2" />
                        </div>
                        <div>
                            <label for="contact_email" class="mh-label">{{ __('messages.application_contact') }}</label>
                            <input id="contact_email" name="contact_email" type="email" value="{{ old('contact_email', $application?->contact_email ?? auth()->user()->email) }}" class="mh-input mt-2" required>
                            <x-input-error :messages="$errors->get('contact_email')" class="mt-2" />
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <button type="submit" class="mh-button-primary">
                            <i data-lucide="send" class="h-5 w-5"></i>
                            {{ $application ? __('messages.update_application') : __('messages.submit_application') }}
                        </button>
                        @if($application)
                            <span class="text-sm font-semibold text-zinc-500">{{ __('messages.application_status') }}: {{ __('messages.application_statuses.'.$application->status) }}</span>
                        @endif
                    </div>
                </form>

                <aside class="space-y-4">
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

                    <div class="mh-card">
                        <span class="mh-badge">{{ __('messages.categories.'.$opportunity->category) }}</span>
                        <h2 class="mt-4 text-xl font-bold">{{ $opportunity->title }}</h2>
                        <div class="mt-5 space-y-3 text-sm text-zinc-600 dark:text-zinc-400">
                            <div><strong>{{ __('messages.deadline') }}:</strong> {{ $opportunity->deadline->translatedFormat('d M Y') }}</div>
                            <div><strong>{{ __('messages.grade') }}:</strong> {{ $opportunity->grade_min }}-{{ $opportunity->grade_max }}</div>
                            <div><strong>{{ __('messages.format') }}:</strong> {{ __('messages.formats.'.$opportunity->format) }}</div>
                        </div>
                    </div>

                    <div class="mh-card">
                        <h2 class="text-lg font-bold">{{ __('messages.ai_draft_helper') }}</h2>
                        <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('messages.ai_draft_helper_text') }}</p>
                        <button type="button" class="mh-button-primary mt-4 w-full" onclick="window.dispatchEvent(new CustomEvent('open-ai-coach', { detail: { context: window.mentoriaAiContext, message: 'Сгенерируй черновик мотивационного ответа для этой заявки. Сделай его конкретным и подходящим школьнику.' } }))">
                            <i data-lucide="sparkles" class="h-5 w-5"></i>
                            {{ __('messages.generate_draft') }}
                        </button>
                        <button type="button" class="mh-button-secondary mt-3 w-full" onclick="window.dispatchEvent(new CustomEvent('open-ai-coach', { detail: { context: window.mentoriaAiContext, message: 'Проверь требования этой возможности и дай checklist, что мне надо дописать перед отправкой.' } }))">
                            <i data-lucide="list-checks" class="h-5 w-5"></i>
                            {{ __('messages.check_checklist') }}
                        </button>
                    </div>

                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm leading-6 text-amber-900 dark:border-amber-400/20 dark:bg-amber-500/10 dark:text-amber-100">
                        {{ __('messages.application_demo_note') }}
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <script>
        window.mentoriaAiContext = {
            type: 'opportunity',
            opportunity_id: @js($opportunity->id),
            label: @js(__('messages.ai_application_context', ['opportunity' => $opportunity->title])),
        };
    </script>
</x-app-layout>
