import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

window.themeController = () => ({
    dark: localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme: dark)').matches),
    init() {
        this.$watch('dark', value => {
            localStorage.setItem('theme', value ? 'dark' : 'light');
            document.documentElement.classList.toggle('dark', value);
            window.lucide?.createIcons();
        });
        document.documentElement.classList.toggle('dark', this.dark);
    },
    toggle() {
        this.dark = !this.dark;
    },
});

window.codeAssignment = (config) => ({
    code: config.initialCode || '',
    running: false,
    result: null,
    error: '',

    statusLabel(status) {
        return {
            passed: 'Пройден',
            wrong_answer: 'Неверный ответ',
            runtime_error: 'Ошибка выполнения',
            time_limit: 'Лимит времени',
            runner_error: 'Ошибка запуска',
            failed: 'Не пройден',
            no_tests: 'Нет тестов',
            unsupported_language: 'Язык не поддерживается',
        }[status] || status;
    },

    statusClass(status) {
        if (status === 'passed') {
            return 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-400/30 dark:bg-emerald-500/10 dark:text-emerald-100';
        }

        return 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-400/30 dark:bg-rose-500/10 dark:text-rose-100';
    },

    async runCode() {
        this.running = true;
        this.error = '';
        this.result = null;

        try {
            const response = await fetch(config.runUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': config.csrfToken,
                },
                body: JSON.stringify({
                    code: this.code,
                    language: config.language,
                }),
            });

            const payload = await response.json();

            if (!response.ok) {
                throw new Error(payload.message || 'Не удалось запустить код.');
            }

            this.result = payload;
        } catch (error) {
            this.error = error.message || 'Не удалось запустить код.';
        } finally {
            this.running = false;
        }
    },
});

document.addEventListener('DOMContentLoaded', () => {
    window.lucide?.createIcons();
});

Alpine.start();
