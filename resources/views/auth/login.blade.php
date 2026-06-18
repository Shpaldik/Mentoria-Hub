<x-guest-layout>
    <div class="mb-6">
        <h1 class="font-display text-3xl font-bold">{{ __('messages.login') }}</h1>
        <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ __('messages.hero_subtitle') }}</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="mh-label">{{ __('messages.email') }}</label>
            <input id="email" class="mh-input mt-2" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <label for="password" class="mh-label">{{ __('messages.password') }}</label>
            <input id="password" class="mh-input mt-2" type="password" name="password" required autocomplete="current-password">
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between gap-4">
            <label for="remember_me" class="inline-flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                <input id="remember_me" type="checkbox" class="rounded border-zinc-300 text-violet-600 focus:ring-violet-500" name="remember">
                {{ __('messages.remember_me') }}
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm font-semibold text-violet-600 hover:text-violet-500" href="{{ route('password.request') }}">
                    {{ __('messages.forgot_password') }}
                </a>
            @endif
        </div>

        <button type="submit" class="mh-button-primary w-full">{{ __('messages.login') }}</button>

        <div class="text-center text-sm text-zinc-600 dark:text-zinc-400">
            {{ __('messages.no_account') }}
            <a href="{{ route('register') }}" class="font-semibold text-violet-600 hover:text-violet-500">{{ __('messages.register') }}</a>
        </div>
    </form>
</x-guest-layout>
