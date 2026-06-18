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
        @php
            $locales = ['ru' => 'RU', 'en' => 'EN', 'kk' => 'KK'];
            $navLink = 'text-sm font-semibold text-zinc-600 transition hover:text-violet-600 dark:text-zinc-300 dark:hover:text-white';
            $activeNavLink = 'text-sm font-semibold text-violet-700 dark:text-violet-300';
        @endphp

        <div class="min-h-screen overflow-hidden bg-zinc-50 text-zinc-950 dark:bg-[#0a0a0f] dark:text-white">
            <header class="sticky top-0 z-40 border-b border-zinc-200/80 bg-white/85 backdrop-blur-xl dark:border-white/10 dark:bg-[#0a0a0f]/82">
                <nav class="mh-container flex h-16 items-center justify-between">
                    <a href="{{ route('home') }}" class="flex items-center gap-3">
                        <span class="grid h-9 w-9 place-items-center rounded-2xl bg-violet-600 text-white shadow-glow">
                            <i data-lucide="sparkles" class="h-5 w-5"></i>
                        </span>
                        <span class="font-display text-lg font-bold tracking-normal">{{ __('messages.brand') }}</span>
                    </a>

                    <div class="hidden items-center gap-7 md:flex">
                        <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? $activeNavLink : $navLink }}">{{ __('messages.nav_home') }}</a>
                        <a href="{{ route('opportunities.index') }}" class="{{ request()->routeIs('opportunities.*') ? $activeNavLink : $navLink }}">{{ __('messages.nav_opportunities') }}</a>
                        <a href="{{ route('courses.index') }}" class="{{ request()->routeIs('courses.*') ? $activeNavLink : $navLink }}">{{ __('messages.nav_courses') }}</a>
                        @auth
                            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? $activeNavLink : $navLink }}">{{ __('messages.nav_dashboard') }}</a>
                            @if(in_array(auth()->user()->role, ['admin', 'teacher'], true))
                                <a href="/admin" class="{{ $navLink }}">{{ __('messages.nav_admin') }}</a>
                            @endif
                        @endauth
                    </div>

                    <div class="hidden items-center gap-2 md:flex">
                        <div class="relative" x-data="{ open: false }">
                            <button type="button" @click="open = !open" class="mh-button-secondary !px-3 !py-2" aria-label="{{ __('messages.language') }}">
                                <i data-lucide="languages" class="h-4 w-4"></i>
                                {{ $locales[app()->getLocale()] ?? 'RU' }}
                            </button>
                            <div x-cloak x-show="open" @click.outside="open = false" x-transition class="absolute right-0 mt-2 w-32 rounded-2xl border border-zinc-200 bg-white p-2 shadow-xl dark:border-white/10 dark:bg-zinc-950">
                                @foreach($locales as $locale => $label)
                                    <a href="{{ route('locale.switch', $locale) }}" class="block rounded-xl px-3 py-2 text-sm font-semibold hover:bg-violet-50 dark:hover:bg-white/10">{{ $label }}</a>
                                @endforeach
                            </div>
                        </div>

                        <button type="button" @click="toggle()" class="mh-button-secondary !px-3 !py-2" aria-label="{{ __('messages.theme') }}">
                            <i x-show="!dark" data-lucide="moon" class="h-4 w-4"></i>
                            <i x-cloak x-show="dark" data-lucide="sun" class="h-4 w-4"></i>
                        </button>

                        @guest
                            <a href="{{ route('login') }}" class="mh-button-secondary !px-4 !py-2">{{ __('messages.login') }}</a>
                            <a href="{{ route('register') }}" class="mh-button-primary !px-4 !py-2">{{ __('messages.register') }}</a>
                        @else
                            <div class="relative" x-data="{ open: false }">
                                <button type="button" @click="open = !open" class="flex items-center gap-2 rounded-full border border-zinc-200 bg-white px-2 py-1.5 text-sm font-semibold dark:border-white/10 dark:bg-white/5">
                                    <span class="grid h-8 w-8 place-items-center rounded-full bg-violet-600 text-xs text-white">{{ \Illuminate\Support\Str::of(auth()->user()->name)->substr(0, 1)->upper() }}</span>
                                    <span class="max-w-28 truncate">{{ auth()->user()->name }}</span>
                                    <i data-lucide="chevron-down" class="h-4 w-4"></i>
                                </button>
                                <div x-cloak x-show="open" @click.outside="open = false" x-transition class="absolute right-0 mt-2 w-48 rounded-2xl border border-zinc-200 bg-white p-2 shadow-xl dark:border-white/10 dark:bg-zinc-950">
                                    <a href="{{ route('profile.edit') }}" class="block rounded-xl px-3 py-2 text-sm font-semibold hover:bg-violet-50 dark:hover:bg-white/10">{{ __('messages.profile') }}</a>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="w-full rounded-xl px-3 py-2 text-left text-sm font-semibold hover:bg-violet-50 dark:hover:bg-white/10">{{ __('messages.logout') }}</button>
                                    </form>
                                </div>
                            </div>
                        @endguest
                    </div>

                    <button type="button" class="mh-button-secondary !px-3 !py-2 md:hidden" x-data @click="$dispatch('toggle-mobile-nav')">
                        <i data-lucide="menu" class="h-5 w-5"></i>
                    </button>
                </nav>

                <div x-data="{ open: false }" @toggle-mobile-nav.window="open = !open" x-cloak x-show="open" x-transition class="border-t border-zinc-200 bg-white px-4 py-4 dark:border-white/10 dark:bg-zinc-950 md:hidden">
                    <div class="flex flex-col gap-3">
                        <a href="{{ route('home') }}" class="{{ $navLink }}">{{ __('messages.nav_home') }}</a>
                        <a href="{{ route('opportunities.index') }}" class="{{ $navLink }}">{{ __('messages.nav_opportunities') }}</a>
                        <a href="{{ route('courses.index') }}" class="{{ $navLink }}">{{ __('messages.nav_courses') }}</a>
                        @auth
                            <a href="{{ route('dashboard') }}" class="{{ $navLink }}">{{ __('messages.nav_dashboard') }}</a>
                            @if(in_array(auth()->user()->role, ['admin', 'teacher'], true))
                                <a href="/admin" class="{{ $navLink }}">{{ __('messages.nav_admin') }}</a>
                            @endif
                        @endauth
                        <div class="flex flex-wrap items-center gap-2 pt-2">
                            @foreach($locales as $locale => $label)
                                <a href="{{ route('locale.switch', $locale) }}" class="mh-button-secondary !px-3 !py-2">{{ $label }}</a>
                            @endforeach
                            <button type="button" @click="toggle()" class="mh-button-secondary !px-3 !py-2">
                                <i x-show="!dark" data-lucide="moon" class="h-4 w-4"></i>
                                <i x-cloak x-show="dark" data-lucide="sun" class="h-4 w-4"></i>
                            </button>
                        </div>
                        @guest
                            <div class="grid grid-cols-2 gap-2 pt-2">
                                <a href="{{ route('login') }}" class="mh-button-secondary !py-2">{{ __('messages.login') }}</a>
                                <a href="{{ route('register') }}" class="mh-button-primary !py-2">{{ __('messages.register') }}</a>
                            </div>
                        @else
                            <form method="POST" action="{{ route('logout') }}" class="pt-2">
                                @csrf
                                <button type="submit" class="mh-button-secondary w-full !py-2">{{ __('messages.logout') }}</button>
                            </form>
                        @endguest
                    </div>
                </div>
            </header>

            @if (session('status'))
                <div class="mh-container pt-4">
                    <div class="rounded-2xl border border-violet-200 bg-violet-50 px-4 py-3 text-sm font-semibold text-violet-800 dark:border-violet-400/30 dark:bg-violet-500/10 dark:text-violet-100">
                        {{ session('status') }}
                    </div>
                </div>
            @endif

            @if (session('error'))
                <div class="mh-container pt-4">
                    <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800 dark:border-rose-400/30 dark:bg-rose-500/10 dark:text-rose-100">
                        {{ session('error') }}
                    </div>
                </div>
            @endif

            <main>
                {{ $slot }}
            </main>

            <footer class="border-t border-zinc-200/80 py-10 dark:border-white/10">
                <div class="mh-container flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
                    <div>
                        <div class="font-display text-lg font-bold">{{ __('messages.brand') }}</div>
                        <p class="mt-2 max-w-xl text-sm text-zinc-600 dark:text-zinc-400">{{ __('messages.hero_subtitle') }}</p>
                    </div>
                    <div class="flex flex-wrap gap-4 text-sm font-semibold text-zinc-600 dark:text-zinc-300">
                        <a href="{{ route('opportunities.index') }}" class="hover:text-violet-600">{{ __('messages.nav_opportunities') }}</a>
                        <a href="{{ route('courses.index') }}" class="hover:text-violet-600">{{ __('messages.nav_courses') }}</a>
                        @auth
                            <a href="{{ route('dashboard') }}" class="hover:text-violet-600">{{ __('messages.nav_dashboard') }}</a>
                        @endauth
                    </div>
                </div>
            </footer>

            @auth
                <x-ai-coach />
            @endauth
        </div>
    </body>
</html>
