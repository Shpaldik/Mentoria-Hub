<div
    x-data="{
        loading: false,
        previewUrl: '',
        selectedPreviewUrl: '',
        pendingImagePath: '',
        pendingPreviewUrl: '',
        candidateSelected: false,
        imageFailed: false,
        error: '',
        init() {
            this.syncPreview();
            this.$nextTick(() => this.syncPreview());
            setTimeout(() => this.syncPreview(), 250);
        },
        syncPreview() {
            const nextUrl = this.toStorageUrl(this.getState('cover_preview_url'))
                || this.toStorageUrl(this.getState('ai_generated_image_path'))
                || this.toStorageUrl(this.getState('cover_image'))
                || this.previewUrl;
            if (nextUrl !== this.previewUrl) {
                this.imageFailed = false;
            }
            this.selectedPreviewUrl = nextUrl;
            if (!this.pendingPreviewUrl) {
                this.previewUrl = nextUrl;
            }
        },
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
        toStorageUrl(value) {
            if (!value) return '';
            if (Array.isArray(value)) value = value[0];
            if (typeof value === 'object') value = Object.values(value)[0];
            if (!value || typeof value !== 'string') return '';
            if (value.startsWith('http://') || value.startsWith('https://') || value.startsWith('/')) return value;
            while (value.startsWith('/')) value = value.slice(1);
            return `/storage/${value}`;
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
            this.imageFailed = false;
            this.candidateSelected = false;
            this.loading = true;

            try {
                const response = await fetch(@js(route('admin.ai.generate-cover')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf(),
                    },
                    body: JSON.stringify({
                        title: this.getState('title') || 'Mentoria course',
                        level: this.getState('level') || 'Beginner',
                        tags: this.tags(),
                        locale: @js(app()->getLocale()),
                    }),
                });
                const data = await response.json();
                if (!response.ok) throw new Error(data.message || 'AI request failed');
                this.pendingImagePath = data.image_path || '';
                this.pendingPreviewUrl = data.image_url || '';
                this.previewUrl = this.pendingPreviewUrl;
            } catch (e) {
                this.error = e.message || 'AI request failed';
            } finally {
                this.loading = false;
            }
        },
        selectPending() {
            if (!this.pendingImagePath) return;
            this.setState('ai_generated_image_path', this.pendingImagePath);
            this.setState('cover_preview_url', this.pendingPreviewUrl);
            this.selectedPreviewUrl = this.pendingPreviewUrl;
            this.previewUrl = this.pendingPreviewUrl;
            this.candidateSelected = true;
            this.imageFailed = false;
        }
    }"
    style="border: 1px solid #ddd6fe; background: #f5f3ff; border-radius: 12px; padding: 18px; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);"
>
    <div style="display: grid; gap: 14px;">
        <div>
            <div style="font-size: 14px; font-weight: 700; color: #2e1065;">{{ __('messages.admin_ai_cover_title') }}</div>
            <p style="margin-top: 4px; font-size: 14px; line-height: 1.55; color: #5b21b6;">{{ __('messages.admin_ai_cover_text') }}</p>
        </div>

        <button
            type="button"
            x-on:click="generate"
            style="display: inline-flex; min-height: 46px; width: 100%; align-items: center; justify-content: center; gap: 10px; border: 0; border-radius: 10px; background: #7c3aed; padding: 12px 18px; color: #fff; font-size: 14px; font-weight: 700; box-shadow: 0 10px 24px rgba(124, 58, 237, 0.24);"
            :disabled="loading"
            x-bind:style="loading
                ? 'display: inline-flex; min-height: 46px; width: 100%; align-items: center; justify-content: center; gap: 10px; border: 0; border-radius: 10px; background: #7c3aed; padding: 12px 18px; color: #fff; font-size: 14px; font-weight: 700; box-shadow: 0 10px 24px rgba(124, 58, 237, 0.18); opacity: .72; cursor: wait;'
                : 'display: inline-flex; min-height: 46px; width: 100%; align-items: center; justify-content: center; gap: 10px; border: 0; border-radius: 10px; background: #7c3aed; padding: 12px 18px; color: #fff; font-size: 14px; font-weight: 700; box-shadow: 0 10px 24px rgba(124, 58, 237, 0.24); cursor: pointer;'"
        >
            <svg x-show="!loading" style="width: 20px; height: 20px; flex: 0 0 auto;" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M12 3l1.6 4.4L18 9l-4.4 1.6L12 15l-1.6-4.4L6 9l4.4-1.6L12 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                <path d="M19 14l.9 2.1L22 17l-2.1.9L19 20l-.9-2.1L16 17l2.1-.9L19 14Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                <path d="M5 13l.8 1.8L8 15.5l-2.2.7L5 18l-.8-1.8L2 15.5l2.2-.7L5 13Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
            </svg>
            <svg x-show="loading" class="animate-spin" style="width: 20px; height: 20px; flex: 0 0 auto;" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3"></circle>
                <path class="opacity-90" d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
            </svg>
            <span x-text="loading ? @js(__('messages.admin_ai_cover_loading')) : (previewUrl ? @js(__('messages.admin_ai_cover_regenerate')) : @js(__('messages.admin_ai_cover')))">{{ __('messages.admin_ai_cover') }}</span>
        </button>
    </div>

    <div x-show="loading" x-transition style="margin-top: 14px; overflow: hidden; border: 1px solid #ddd6fe; background: rgba(255,255,255,.82); border-radius: 10px;">
        <div style="height: 4px; width: 100%; overflow: hidden; background: #ede9fe;">
            <div class="animate-pulse" style="height: 100%; width: 34%; background: #7c3aed;"></div>
        </div>
        <div style="display: flex; align-items: center; gap: 10px; padding: 14px; color: #5b21b6; font-size: 14px; font-weight: 600;">
            <span class="animate-pulse" style="height: 10px; width: 10px; border-radius: 999px; background: #7c3aed;"></span>
            {{ __('messages.admin_ai_cover_loading_text') }}
        </div>
    </div>

    <div x-show="previewUrl && !imageFailed" x-transition style="margin-top: 14px;">
        <div style="overflow: hidden; border: 1px solid #ddd6fe; background: #fff; border-radius: 12px; padding: 8px; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);">
            <img :src="previewUrl" x-on:error="imageFailed = true" alt="{{ __('messages.admin_ai_cover_preview') }}" style="display: block; aspect-ratio: 16 / 9; width: 100%; border-radius: 8px; object-fit: cover;">
        </div>
        <div x-show="pendingImagePath && !candidateSelected" x-transition style="margin-top: 10px; display: grid; gap: 8px;">
            <button
                type="button"
                x-on:click="selectPending"
                style="display: inline-flex; min-height: 42px; width: 100%; align-items: center; justify-content: center; gap: 8px; border: 0; border-radius: 10px; background: #16a34a; padding: 10px 16px; color: #fff; font-size: 14px; font-weight: 800; box-shadow: 0 10px 22px rgba(22, 163, 74, 0.20); cursor: pointer;"
            >
                <svg style="width: 19px; height: 19px; flex: 0 0 auto;" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M20 6 9 17l-5-5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                {{ __('messages.admin_ai_cover_use') }}
            </button>
            <p style="margin: 0; font-size: 12px; line-height: 1.45; color: #7c2d12;">{{ __('messages.admin_ai_cover_candidate_hint') }}</p>
        </div>
        <p x-show="candidateSelected" x-transition style="margin-top: 10px; border: 1px solid #bbf7d0; background: #f0fdf4; border-radius: 10px; padding: 10px 12px; font-size: 13px; line-height: 1.45; color: #166534; font-weight: 700;">{{ __('messages.admin_ai_cover_selected') }}</p>
        <p x-show="!pendingImagePath" style="margin-top: 8px; font-size: 12px; color: #6d28d9;">{{ __('messages.admin_ai_cover_hint') }}</p>
    </div>

    <div x-show="previewUrl && imageFailed" x-transition style="margin-top: 14px; border: 1px solid #fde68a; background: #fffbeb; border-radius: 10px; padding: 14px; color: #92400e; font-size: 14px; font-weight: 600;">
        {{ __('messages.admin_ai_cover_broken') }}
    </div>

    <p x-show="error" x-text="error" style="margin-top: 12px; color: #dc2626; font-size: 14px; font-weight: 700;"></p>
</div>
