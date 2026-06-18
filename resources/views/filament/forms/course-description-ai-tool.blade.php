<div
    x-data="{
        open: false,
        loading: false,
        brief: '',
        error: '',
        component() {
            const root = this.$root.closest('[wire\\:id]') || document.querySelector('[wire\\:id]');
            return root && window.Livewire ? window.Livewire.find(root.getAttribute('wire:id')) : null;
        },
        getState(path) {
            const component = this.component();
            try {
                const value = component?.get(`data.${path}`);
                return value ?? '';
            } catch (e) {
                const field = document.querySelector(`[name='data[${path}]'], #data\\\\.${path}`);
                return field?.value ?? '';
            }
        },
        setState(path, value) {
            const component = this.component();
            try {
                component?.set(`data.${path}`, value);
            } catch (e) {}
            const field = document.querySelector(`[name='data[${path}]'], #data\\\\.${path}`);
            if (field) {
                field.value = value;
                field.dispatchEvent(new Event('input', { bubbles: true }));
                field.dispatchEvent(new Event('change', { bubbles: true }));
            }
        },
        tags() {
            const tags = this.getState('tags');
            if (Array.isArray(tags)) return tags;
            if (typeof tags === 'string') return tags.split(',').map(tag => tag.trim()).filter(Boolean);
            return [];
        },
        csrf() {
            return document.querySelector('meta[name=csrf-token]')?.content || @js(csrf_token());
        },
        async generate() {
            this.error = '';
            this.loading = true;
            const tags = this.tags();
            if (this.brief.trim()) tags.push(this.brief.trim());

            try {
                const response = await fetch(@js(route('admin.ai.generate-description')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf(),
                    },
                    body: JSON.stringify({
                        title: this.getState('title') || 'Mentoria course',
                        level: this.getState('level') || 'Beginner',
                        tags,
                    }),
                });
                const data = await response.json();
                if (!response.ok) throw new Error(data.message || 'AI request failed');
                this.setState('description', data.description || '');
            } catch (e) {
                this.error = e.message || 'AI request failed';
            } finally {
                this.loading = false;
            }
        }
    }"
    class="rounded-xl border border-violet-200 bg-violet-50/70 p-4 dark:border-violet-500/30 dark:bg-violet-500/10"
>
    <div class="flex flex-wrap items-center gap-3">
        <button type="button" x-on:click="open = !open" class="inline-flex items-center gap-2 rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-violet-500">
            <span>✨</span>
            <span>{{ __('messages.admin_ai_description') }}</span>
        </button>
    </div>

    <div x-show="open" x-transition class="mt-4 space-y-3">
        <textarea x-model="brief" rows="2" class="block w-full rounded-lg border-violet-200 bg-white text-sm shadow-sm focus:border-violet-500 focus:ring-violet-500 dark:border-violet-500/30 dark:bg-gray-900" placeholder="{{ __('messages.admin_ai_brief_placeholder') }}"></textarea>
        <button type="button" x-on:click="generate" class="inline-flex items-center gap-2 rounded-lg border border-violet-300 px-4 py-2 text-sm font-semibold text-violet-700 transition hover:bg-violet-100 dark:text-violet-200 dark:hover:bg-violet-500/20" :disabled="loading">
            <span x-text="loading ? @js(__('messages.ai_typing')) : @js(__('messages.admin_ai_insert_description'))"></span>
        </button>
    </div>

    <p x-show="error" x-text="error" class="mt-3 text-sm font-semibold text-red-600"></p>
</div>
