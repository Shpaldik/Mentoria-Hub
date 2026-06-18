<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-data="themeController()" x-init="init()">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'Mentoria Hub') }}</title>
        <script>
            if (localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        </script>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
        <script src="https://unpkg.com/lucide@latest"></script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-zinc-50 text-zinc-950 dark:bg-[#0a0a0f] dark:text-white">
            <div class="mh-container flex min-h-screen items-center justify-center py-12">
                <div class="w-full max-w-md">
                    <div class="mb-8 flex items-center justify-between">
                        <a href="{{ route('home') }}" class="flex items-center gap-3">
                            <span class="grid h-10 w-10 place-items-center rounded-2xl bg-violet-600 text-white shadow-glow">
                                <i data-lucide="sparkles" class="h-5 w-5"></i>
                            </span>
                            <span class="font-display text-xl font-bold">{{ __('messages.brand') }}</span>
                        </a>
                        <button type="button" @click="toggle()" class="mh-button-secondary !px-3 !py-2" aria-label="{{ __('messages.theme') }}">
                            <i x-show="!dark" data-lucide="moon" class="h-4 w-4"></i>
                            <i x-cloak x-show="dark" data-lucide="sun" class="h-4 w-4"></i>
                        </button>
                    </div>

                    <div class="mh-card">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
