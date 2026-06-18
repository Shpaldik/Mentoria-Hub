@once
    <script>
        window.aiCoachWidget = (config) => ({
            open: false,
            loaded: false,
            loading: false,
            responding: false,
            clearing: false,
            draft: '',
            messages: [],
            greeting: config.greeting,
            context: window.mentoriaAiContext || null,
            contextLabel: window.mentoriaAiContext?.label || '',

            init() {
                window.addEventListener('open-ai-coach', async (event) => {
                    if (event.detail?.context) {
                        this.context = event.detail.context;
                        this.contextLabel = event.detail.context.label || this.contextLabel;
                    }

                    await this.openPanel();

                    if (event.detail?.message) {
                        this.ask(event.detail.message);
                    }
                });
            },

            async openPanel() {
                if (window.mentoriaAiContext) {
                    this.context = window.mentoriaAiContext;
                    this.contextLabel = window.mentoriaAiContext.label || this.contextLabel;
                }

                this.open = true;

                if (!this.loaded) {
                    await this.loadHistory();
                }

                this.$nextTick(() => window.lucide?.createIcons());
            },

            async loadHistory() {
                try {
                    const response = await fetch(config.historyUrl, { headers: { 'Accept': 'application/json' } });
                    const data = await response.json();
                    this.greeting = data.greeting || this.greeting;
                    this.messages = (data.messages || []).length ? data.messages : [{ role: 'assistant', text: this.greeting }];
                    this.loaded = true;
                } catch (e) {
                    this.messages = [{ role: 'assistant', text: this.greeting }];
                    this.loaded = true;
                } finally {
                    this.scroll();
                }
            },

            csrf() {
                return document.querySelector('meta[name=csrf-token]').content;
            },

            scroll() {
                this.$nextTick(() => {
                    if (this.$refs.scrollbox) {
                        this.$refs.scrollbox.scrollTop = this.$refs.scrollbox.scrollHeight;
                    }
                });
            },

            escapeHtml(value) {
                const div = document.createElement('div');
                div.textContent = String(value || '');
                return div.innerHTML;
            },

            renderMarkdown(value) {
                let html = this.escapeHtml(value);
                html = html.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
                html = html.replace(/\*(.+?)\*/g, '<em>$1</em>');
                return html.split('\n').join('<br>');
            },

            async typeAssistant(text) {
                const chars = Array.from(text || '');
                const index = this.messages.push({ role: 'assistant', text: '', typing: true }) - 1;
                this.responding = true;
                this.scroll();

                for (let position = 0; position < chars.length; position += 2) {
                    this.messages[index].text += chars.slice(position, position + 2).join('');
                    if (position % 8 === 0) this.scroll();
                    await new Promise(resolve => setTimeout(resolve, 10));
                }

                this.messages[index].typing = false;
                this.responding = false;
                this.scroll();
            },

            async send() {
                const text = this.draft.trim();
                if (!text || this.loading || this.responding) return;

                this.messages.push({ role: 'user', text });
                this.draft = '';
                this.loading = true;
                this.scroll();

                try {
                    const response = await fetch(config.sendUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrf(),
                        },
                        body: JSON.stringify({ message: text, context: this.context }),
                    });
                    const data = await response.json();
                    this.loading = false;
                    await this.typeAssistant(data.reply || config.fallback);
                } catch (e) {
                    this.loading = false;
                    await this.typeAssistant(config.fallback);
                } finally {
                    this.loading = false;
                    this.responding = false;
                    this.scroll();
                }
            },

            async clearHistory() {
                if (this.clearing) return;

                this.clearing = true;

                try {
                    const response = await fetch(config.destroyUrl, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrf(),
                        },
                    });
                    const data = await response.json();
                    this.greeting = data.greeting || this.greeting;
                    this.messages = [{ role: 'assistant', text: this.greeting }];
                } finally {
                    this.clearing = false;
                    this.scroll();
                }
            },

            ask(text) {
                if (this.loading || this.responding) return;
                this.draft = text;
                this.send();
            },
        });
    </script>
@endonce

<div
    x-data="aiCoachWidget({
        historyUrl: @js(route('ai-coach.history')),
        sendUrl: @js(route('ai-coach.send')),
        destroyUrl: @js(route('ai-coach.destroy')),
        greeting: @js(__('messages.ai_greeting')),
        fallback: @js(__('messages.ai_mock_default')),
    })"
    class="fixed bottom-7 right-7 z-[60]"
>
    <button
        type="button"
        @click="openPanel"
        x-show="!open"
        x-transition
        class="relative flex h-16 items-center justify-center gap-3 rounded-full bg-gradient-to-r from-violet-600 to-fuchsia-600 px-5 pr-6 text-white shadow-[0_18px_45px_rgba(139,92,246,0.38)] transition hover:-translate-y-0.5 hover:shadow-[0_22px_55px_rgba(139,92,246,0.48)]"
        aria-label="{{ __('messages.ai_coach') }}"
    >
        <span class="absolute inset-0 animate-ping rounded-full bg-violet-500 opacity-20"></span>
        <span class="relative grid h-10 w-10 place-items-center rounded-full bg-white/15">
            <i data-lucide="sparkles" class="h-5 w-5"></i>
        </span>
        <span class="relative whitespace-nowrap text-base font-extrabold">{{ __('messages.ai_ask_coach') }}</span>
    </button>

    <div
        x-cloak
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-x-full opacity-0"
        x-transition:enter-end="translate-x-0 opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-x-0 opacity-100"
        x-transition:leave-end="translate-x-full opacity-0"
        class="fixed inset-y-0 right-0 flex w-full max-w-xl flex-col border-l border-zinc-200 bg-white shadow-2xl dark:border-white/10 dark:bg-[#0d0d12] sm:w-[34rem]"
    >
        <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4 dark:border-white/10">
            <div class="flex items-center gap-3">
                <span class="grid h-11 w-11 place-items-center rounded-full bg-gradient-to-r from-violet-600 to-fuchsia-600 text-white shadow-glow">
                    <i data-lucide="sparkles" class="h-5 w-5"></i>
                </span>
                <div>
                    <div class="font-bold">{{ __('messages.ai_coach_title') }}</div>
                    <div class="text-xs text-zinc-500 dark:text-zinc-400">
                        <span x-text="contextLabel || @js(__('messages.ai_coach_subtitle'))"></span>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" @click="clearHistory" class="rounded-full p-2 text-zinc-500 hover:bg-zinc-100 hover:text-violet-600 dark:hover:bg-white/10" title="{{ __('messages.ai_clear') }}">
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                </button>
                <button type="button" @click="open = false" class="rounded-full p-2 text-zinc-500 hover:bg-zinc-100 dark:hover:bg-white/10" aria-label="Close">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
        </div>

        <div x-ref="scrollbox" class="flex-1 space-y-4 overflow-y-auto px-5 py-5">
            <template x-for="(message, index) in messages" :key="index">
                <div class="flex" :class="message.role === 'user' ? 'justify-end' : 'justify-start'">
                    <div
                        class="max-w-[84%] rounded-2xl px-4 py-3 text-sm leading-6"
                        :class="message.role === 'user'
                            ? 'rounded-br-md bg-violet-600 text-white'
                            : 'rounded-bl-md border border-zinc-200 bg-zinc-50 text-zinc-800 dark:border-white/10 dark:bg-white/[0.06] dark:text-zinc-100'"
                    >
                        <span class="ai-message-text" x-html="renderMarkdown(message.text)"></span><span x-show="message.typing" class="ml-0.5 inline-block h-4 w-1 translate-y-0.5 animate-pulse rounded-full bg-violet-500"></span>
                    </div>
                </div>
            </template>

            <div x-show="loading" class="flex items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400">
                <span>{{ __('messages.ai_typing') }}</span>
                <span class="flex gap-1">
                    <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-violet-500"></span>
                    <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-violet-500 [animation-delay:120ms]"></span>
                    <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-violet-500 [animation-delay:240ms]"></span>
                </span>
            </div>
        </div>

        <div class="border-t border-zinc-200 bg-white/95 px-4 pt-3 dark:border-white/10 dark:bg-[#0d0d12]/95">
            <div class="mb-2 text-[0.65rem] font-extrabold uppercase tracking-[0.18em] text-zinc-400">{{ __('messages.ai_suggested_questions') }}</div>
            <div class="flex flex-wrap gap-2 pb-3">
                <button type="button" @click="ask(@js(__('messages.ai_suggest_explain')))" :disabled="loading || responding" class="rounded-full border border-violet-200 bg-violet-50 px-3.5 py-2 text-xs font-bold text-violet-700 transition hover:bg-violet-100 disabled:cursor-wait disabled:opacity-50 dark:border-violet-400/30 dark:bg-violet-500/10 dark:text-violet-200">{{ __('messages.ai_suggest_explain') }}</button>
                <button type="button" @click="ask(@js(__('messages.ai_suggest_next_step')))" :disabled="loading || responding" class="rounded-full border border-violet-200 bg-violet-50 px-3.5 py-2 text-xs font-bold text-violet-700 transition hover:bg-violet-100 disabled:cursor-wait disabled:opacity-50 dark:border-violet-400/30 dark:bg-violet-500/10 dark:text-violet-200">{{ __('messages.ai_suggest_next_step') }}</button>
                <button type="button" @click="ask(@js(__('messages.ai_suggest_quiz')))" :disabled="loading || responding" class="rounded-full border border-violet-200 bg-violet-50 px-3.5 py-2 text-xs font-bold text-violet-700 transition hover:bg-violet-100 disabled:cursor-wait disabled:opacity-50 dark:border-violet-400/30 dark:bg-violet-500/10 dark:text-violet-200">{{ __('messages.ai_suggest_quiz') }}</button>
            </div>
        </div>

        <form @submit.prevent="send" class="bg-white/95 p-4 pt-1 dark:bg-[#0d0d12]/95">
            <div class="flex gap-2">
                <input x-model="draft" type="text" class="mh-input !h-[3.25rem] !min-h-0 !rounded-full !border-zinc-200 !bg-white !px-5 !py-3 text-sm shadow-sm dark:!border-white/10 dark:!bg-white/[0.06]" placeholder="{{ __('messages.ai_placeholder') }}">
                <button type="submit" class="grid h-[3.25rem] w-[3.25rem] shrink-0 place-items-center rounded-full bg-gradient-to-r from-violet-600 to-fuchsia-600 text-white shadow-glow disabled:cursor-wait disabled:opacity-60" :disabled="loading || responding">
                    <i data-lucide="arrow-up" class="h-5 w-5"></i>
                    <span class="sr-only">{{ __('messages.ai_send') }}</span>
                </button>
            </div>
        </form>
    </div>
</div>
