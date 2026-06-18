<x-guest-layout>
    <div class="mb-6">
        <h1 class="font-display text-3xl font-bold">{{ __('messages.register') }}</h1>
        <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ __('messages.onboarding_subtitle') }}</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="mh-label">{{ __('messages.name') }}</label>
            <input id="name" class="mh-input mt-2" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <label for="email" class="mh-label">{{ __('messages.email') }}</label>
            <input id="email" class="mh-input mt-2" type="email" name="email" value="{{ old('email') }}" required autocomplete="username">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <label for="password" class="mh-label">{{ __('messages.password') }}</label>
            <input id="password" class="mh-input mt-2" type="password" name="password" required autocomplete="new-password">
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <label for="password_confirmation" class="mh-label">{{ __('messages.confirm_password') }}</label>
            <input id="password_confirmation" class="mh-input mt-2" type="password" name="password_confirmation" required autocomplete="new-password">
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <button type="submit" class="mh-button-primary w-full">{{ __('messages.register') }}</button>

        <div class="text-center text-sm text-zinc-600 dark:text-zinc-400">
            {{ __('messages.already_registered') }}
            <a href="{{ route('login') }}" class="font-semibold text-violet-600 hover:text-violet-500">{{ __('messages.login') }}</a>
        </div>
    </form>
</x-guest-layout>
