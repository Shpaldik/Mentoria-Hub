<x-app-layout>
    <section class="py-14 sm:py-20">
        <div class="mh-container" x-data="{
            opportunities: @js($opportunitiesPayload),
            search: '',
            category: '',
            format: '',
            grade: '',
            direction: '',
            categoryLabels: @js(__('messages.categories')),
            formatLabels: @js(__('messages.formats')),
            isAuthenticated: @js(auth()->check()),
            fitToneClass(tone) {
                return {
                    strong: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-400/30 dark:bg-emerald-500/10 dark:text-emerald-200',
                    good: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-400/30 dark:bg-amber-500/10 dark:text-amber-100',
                    low: 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-400/30 dark:bg-rose-500/10 dark:text-rose-100',
                    neutral: 'border-zinc-200 bg-zinc-100 text-zinc-700 dark:border-white/10 dark:bg-white/10 dark:text-zinc-200',
                }[tone] || 'border-zinc-200 bg-zinc-100 text-zinc-700 dark:border-white/10 dark:bg-white/10 dark:text-zinc-200';
            },
            get filtered() {
                const query = this.search.toLowerCase();
                return this.opportunities.filter(item => {
                    const haystack = [item.title, item.description, item.category, item.format, ...(item.tags || [])].join(' ').toLowerCase();
                    const matchesSearch = !query || haystack.includes(query);
                    const matchesCategory = !this.category || item.category === this.category;
                    const matchesFormat = !this.format || item.format === this.format;
                    const matchesGrade = !this.grade || (item.grade_min <= Number(this.grade) && item.grade_max >= Number(this.grade));
                    const matchesDirection = !this.direction || (item.tags || []).includes(this.direction);
                    return matchesSearch && matchesCategory && matchesFormat && matchesGrade && matchesDirection;
                });
            },
            get featured() {
                return this.filtered[0] || null;
            },
            get remaining() {
                return this.filtered.slice(1);
            },
            async toggle(item) {
                if (!this.isAuthenticated) {
                    window.location.href = @js(route('login'));
                    return;
                }
                const response = await fetch(item.save_url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                });
                const data = await response.json();
                item.saved = data.saved;
            }
        }">
            <div class="grid gap-6 lg:grid-cols-[1fr_420px] lg:items-end">
                <div class="max-w-3xl">
                    <span class="mh-badge">{{ __('messages.nav_opportunities') }}</span>
                    <h1 class="mt-5 font-display text-4xl font-bold sm:text-5xl">{{ __('messages.opportunities_title') }}</h1>
                    <p class="mt-4 text-lg leading-8 text-zinc-600 dark:text-zinc-400">{{ __('messages.opportunities_subtitle') }}</p>
                </div>
                <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-white/[0.04]">
                    <p class="text-xs font-extrabold uppercase tracking-[0.18em] text-violet-600 dark:text-violet-300">{{ __('messages.opportunity_radar_kicker') }}</p>
                    <div class="mt-4 grid grid-cols-3 gap-3 text-center">
                        <div class="rounded-lg bg-violet-50 p-3 dark:bg-violet-500/10">
                            <div class="text-2xl font-black text-violet-700 dark:text-violet-200" x-text="filtered.length"></div>
                            <div class="mt-1 text-[11px] font-bold text-zinc-500">{{ __('messages.opportunity_radar_found') }}</div>
                        </div>
                        <div class="rounded-lg bg-cyan-50 p-3 dark:bg-cyan-500/10">
                            <div class="text-2xl font-black text-cyan-700 dark:text-cyan-200">{{ count($newsItems) }}</div>
                            <div class="mt-1 text-[11px] font-bold text-zinc-500">{{ __('messages.opportunity_radar_news') }}</div>
                        </div>
                        <div class="rounded-lg bg-emerald-50 p-3 dark:bg-emerald-500/10">
                            <div class="text-2xl font-black text-emerald-700 dark:text-emerald-200">8-11</div>
                            <div class="mt-1 text-[11px] font-bold text-zinc-500">{{ __('messages.opportunity_radar_grades') }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-10 grid gap-3 rounded-2xl border border-zinc-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-white/[0.04] md:grid-cols-5">
                <div class="md:col-span-2">
                    <label class="mh-label">{{ __('messages.search') }}</label>
                    <input x-model.debounce.150ms="search" class="mh-input mt-2" placeholder="{{ __('messages.search_placeholder') }}">
                </div>
                <div>
                    <label class="mh-label">{{ __('messages.category') }}</label>
                    <select x-model="category" class="mh-input mt-2">
                        <option value="">{{ __('messages.all_categories') }}</option>
                        @foreach($categories as $category)
                            <option value="{{ $category }}">{{ __('messages.categories.'.$category) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mh-label">{{ __('messages.grade') }}</label>
                    <select x-model="grade" class="mh-input mt-2">
                        <option value="">{{ __('messages.all_grades') }}</option>
                        @foreach($grades as $grade)
                            <option value="{{ $grade }}">{{ $grade }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mh-label">{{ __('messages.format') }}</label>
                    <select x-model="format" class="mh-input mt-2">
                        <option value="">{{ __('messages.all_formats') }}</option>
                        @foreach($formats as $format)
                            <option value="{{ $format }}">{{ __('messages.formats.'.$format) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="mh-label">{{ __('messages.direction') }}</label>
                    <select x-model="direction" class="mh-input mt-2">
                        <option value="">{{ __('messages.all_directions') }}</option>
                        @foreach($directions as $direction)
                            <option value="{{ $direction }}">{{ $direction }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <section class="mt-8 rounded-2xl border border-cyan-200 bg-cyan-50/80 p-5 dark:border-cyan-300/20 dark:bg-cyan-500/10">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-[0.18em] text-cyan-700 dark:text-cyan-200">{{ __('messages.opportunity_news_kicker') }}</p>
                        <h2 class="mt-2 text-2xl font-bold">{{ __('messages.opportunity_news_title') }}</h2>
                        <p class="mt-2 max-w-2xl text-sm leading-6 text-cyan-950/70 dark:text-cyan-100/75">{{ __('messages.opportunity_news_subtitle') }}</p>
                    </div>
                </div>

                <div class="mt-5 grid gap-4 lg:grid-cols-4">
                    @forelse($newsItems as $news)
                        <a href="{{ $news['url'] }}" target="_blank" rel="noopener" class="group overflow-hidden rounded-lg border border-white/70 bg-white shadow-sm transition hover:-translate-y-0.5 hover:border-cyan-300 dark:border-white/10 dark:bg-white/10">
                            <div class="aspect-[16/9] bg-cyan-100 dark:bg-cyan-950">
                                <img src="{{ $news['image_url'] }}" alt="{{ $news['title'] }}" class="h-full w-full object-cover">
                            </div>
                            <div class="p-4">
                                <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold uppercase tracking-[0.12em] text-cyan-700 dark:text-cyan-200">
                                    <span>{{ $news['source'] }}</span>
                                    @if($news['published_label'])
                                        <span>{{ $news['published_label'] }}</span>
                                    @endif
                                </div>
                                <h3 class="mt-2 line-clamp-2 min-h-[3rem] text-sm font-black leading-6 group-hover:text-cyan-700 dark:group-hover:text-cyan-200">{{ $news['title'] }}</h3>
                                <p class="mt-2 line-clamp-2 text-xs leading-5 text-zinc-600 dark:text-zinc-300">{{ $news['summary'] }}</p>
                            </div>
                        </a>
                    @empty
                        <div class="rounded-lg border border-white/70 bg-white p-4 text-sm text-zinc-600 dark:border-white/10 dark:bg-white/10 dark:text-zinc-300 lg:col-span-4">
                            {{ __('messages.opportunity_news_empty') }}
                        </div>
                    @endforelse
                </div>
            </section>

            <section x-show="featured" x-transition class="mt-8 grid gap-5 lg:grid-cols-[1.2fr_0.8fr]">
                <article class="relative min-h-[420px] overflow-hidden rounded-2xl border border-zinc-200 bg-zinc-950 text-white shadow-xl shadow-zinc-950/10 dark:border-white/10">
                    <img :src="featured?.image_url" :alt="featured?.title" class="absolute inset-0 h-full w-full object-cover opacity-70">
                    <div class="absolute inset-0 bg-[linear-gradient(to_right,rgba(10,10,15,.94),rgba(10,10,15,.54),rgba(10,10,15,.18))]"></div>
                    <div class="relative flex min-h-[420px] flex-col justify-between p-6 sm:p-8">
                        <div>
                            <div class="flex flex-wrap gap-2">
                                <span class="rounded-full bg-white/15 px-3 py-1 text-xs font-extrabold uppercase tracking-[0.12em]" x-text="categoryLabels[featured?.category] || featured?.category"></span>
                                <span class="rounded-full bg-white/15 px-3 py-1 text-xs font-extrabold uppercase tracking-[0.12em]" x-text="formatLabels[featured?.format] || featured?.format"></span>
                            </div>
                            <p class="mt-8 text-sm font-extrabold uppercase tracking-[0.18em] text-cyan-200">{{ __('messages.opportunity_spotlight_kicker') }}</p>
                            <h2 class="mt-3 max-w-2xl font-display text-4xl font-black leading-tight sm:text-5xl" x-text="featured?.title"></h2>
                            <p class="mt-4 max-w-2xl text-base leading-7 text-zinc-200" x-text="featured?.description"></p>
                        </div>
                        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                            <a :href="featured?.show_url" class="mh-button-primary justify-center">{{ __('messages.details') }}</a>
                            <button type="button" @click="toggle(featured)" class="mh-button-secondary justify-center !border-white/20 !bg-white/10 !text-white hover:!border-violet-300">
                                <span x-text="featured?.saved ? '★' : '☆'"></span>
                                <span x-text="featured?.saved ? @js(__('messages.saved')) : @js(__('messages.save'))"></span>
                            </button>
                        </div>
                    </div>
                </article>

                <aside class="grid gap-4">
                    <div class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-white/10 dark:bg-white/[0.04]">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-zinc-500">{{ __('messages.deadline') }}</p>
                                <div class="mt-1 text-2xl font-black" x-text="featured?.deadline_label"></div>
                            </div>
                            <i data-lucide="calendar-days" class="h-9 w-9 text-cyan-500"></i>
                        </div>
                    </div>
                    <div class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-white/10 dark:bg-white/[0.04]">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-zinc-500">Mentoria match</p>
                                <div class="mt-1 text-2xl font-black" x-text="(featured?.fit?.score || 0) + '%'"></div>
                                <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-400" x-text="featured?.fit?.label"></p>
                            </div>
                            <i data-lucide="target" class="h-9 w-9 text-violet-500"></i>
                        </div>
                    </div>
                    <div class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-white/10 dark:bg-white/[0.04]">
                        <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-zinc-500">{{ __('messages.direction') }}</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <template x-for="tag in (featured?.tags || []).slice(0, 5)" :key="tag">
                                <span class="rounded-full border border-cyan-200 px-3 py-1 text-xs font-bold text-cyan-700 dark:border-cyan-300/30 dark:text-cyan-200" x-text="tag"></span>
                            </template>
                        </div>
                    </div>
                </aside>
            </section>

            <div class="mt-8 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                <template x-for="item in remaining" :key="item.id">
                    <article class="mh-card flex min-h-[430px] flex-col overflow-hidden !p-0">
                        <div class="relative aspect-[16/9] bg-zinc-100 dark:bg-zinc-900">
                            <img :src="item.image_url" x-show="item.image_url" :alt="item.title" class="h-full w-full object-cover">
                            <div x-show="!item.image_url" class="grid h-full w-full place-items-center text-zinc-400">
                                <i data-lucide="sparkles" class="h-12 w-12"></i>
                            </div>
                            <div class="absolute left-4 top-4">
                                <span class="mh-badge bg-white/95" x-text="categoryLabels[item.category] || item.category"></span>
                            </div>
                            <button type="button" @click="toggle(item)" class="absolute right-4 top-4 grid h-10 w-10 place-items-center rounded-full border border-white/70 bg-white/90 text-lg shadow-sm transition hover:border-violet-300 hover:text-violet-600 dark:border-white/10 dark:bg-zinc-950/90" :class="item.saved ? 'bg-violet-600 text-white border-violet-600' : ''" aria-label="{{ __('messages.save') }}">
                                <span x-text="item.saved ? '★' : '☆'"></span>
                            </button>
                        </div>

                        <div class="flex flex-1 flex-col p-6">
                        <h2 class="text-xl font-bold leading-snug" x-text="item.title"></h2>
                        <p class="mt-3 line-clamp-3 min-h-[4.5rem] text-sm leading-6 text-zinc-600 dark:text-zinc-400" x-text="item.description"></p>

                        <div class="mt-5 rounded-2xl border p-4" :class="fitToneClass(item.fit.tone)">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-xs font-extrabold uppercase tracking-wide opacity-75">Mentoria match</div>
                                    <div class="mt-1 text-sm font-bold" x-text="item.fit.label"></div>
                                </div>
                                <div class="text-2xl font-black" x-text="item.fit.score + '%'"></div>
                            </div>
                            <p class="mt-2 line-clamp-2 text-xs leading-5 opacity-80" x-text="item.fit.reasons[0] || item.fit.gaps[0]"></p>
                        </div>

                        <div class="mt-5 flex flex-wrap gap-2 text-xs font-semibold text-zinc-600 dark:text-zinc-300">
                            <span class="rounded-full bg-zinc-100 px-3 py-1 dark:bg-white/10" x-text="formatLabels[item.format] || item.format"></span>
                            <span class="rounded-full bg-zinc-100 px-3 py-1 dark:bg-white/10">{{ __('messages.for_grades') }} <span x-text="item.grade_min + '-' + item.grade_max"></span></span>
                            <span class="rounded-full bg-zinc-100 px-3 py-1 dark:bg-white/10">{{ __('messages.deadline') }} <span x-text="item.deadline_label"></span></span>
                        </div>

                        <div class="mt-auto pt-6">
                            <a :href="item.show_url" class="mh-button-secondary w-full !py-2.5">{{ __('messages.details') }}</a>
                        </div>
                        </div>
                    </article>
                </template>
            </div>

            <div x-show="filtered.length === 0" class="mh-card mt-8 text-center text-zinc-600 dark:text-zinc-400">
                {{ __('messages.search_placeholder') }}
            </div>
        </div>
    </section>
</x-app-layout>
