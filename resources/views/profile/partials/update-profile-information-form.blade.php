<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('messages.profile_information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('messages.profile_information_hint') }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" :value="__('messages.name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('messages.email')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="border-t border-gray-200 pt-6">
            <h3 class="text-base font-semibold text-gray-900">{{ __('messages.learning_profile') }}</h3>
            <p class="mt-1 text-sm text-gray-600">{{ __('messages.learning_profile_hint') }}</p>
        </div>

        <div>
            <x-input-label for="grade" :value="__('messages.grade')" />
            <select id="grade" name="grade" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @foreach([8, 9, 10, 11] as $grade)
                    <option value="{{ $grade }}" @selected((int) old('grade', $user->grade) === $grade)>{{ $grade }}</option>
                @endforeach
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('grade')" />
        </div>

        <div>
            <x-input-label :value="__('messages.choose_interests')" />
            <div class="mt-3 grid gap-2 sm:grid-cols-2">
                @foreach($interestOptions as $interest)
                    <label class="flex items-center gap-2 rounded-md border border-gray-200 px-3 py-2 text-sm text-gray-800">
                        <input type="checkbox" name="interests[]" value="{{ $interest }}" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" @checked(in_array($interest, old('interests', $user->interests ?? []), true))>
                        <span>{{ $interest }}</span>
                    </label>
                @endforeach
            </div>
            <x-input-error class="mt-2" :messages="$errors->get('interests')" />
        </div>

        <div>
            <x-input-label :value="__('messages.choose_subjects')" />
            <div class="mt-3 grid gap-2 sm:grid-cols-2">
                @foreach($subjectOptions as $subject)
                    <label class="flex items-center gap-2 rounded-md border border-gray-200 px-3 py-2 text-sm text-gray-800">
                        <input type="checkbox" name="subjects[]" value="{{ $subject }}" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" @checked(in_array($subject, old('subjects', $user->subjects ?? []), true))>
                        <span>{{ $subject }}</span>
                    </label>
                @endforeach
            </div>
            <x-input-error class="mt-2" :messages="$errors->get('subjects')" />
        </div>

        <div>
            <x-input-label :value="__('messages.choose_goals')" />
            <div class="mt-3 grid gap-2 sm:grid-cols-2">
                @foreach($goalOptions as $goal)
                    <label class="flex items-center gap-2 rounded-md border border-gray-200 px-3 py-2 text-sm text-gray-800">
                        <input type="checkbox" name="goals[]" value="{{ $goal }}" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" @checked(in_array($goal, old('goals', $user->goals ?? []), true))>
                        <span>{{ __('messages.goals.'.$goal) }}</span>
                    </label>
                @endforeach
            </div>
            <x-input-error class="mt-2" :messages="$errors->get('goals')" />
        </div>

        <div>
            <x-input-label for="other_goal" :value="__('messages.other_goal')" />
            <x-text-input id="other_goal" name="other_goal" type="text" class="mt-1 block w-full" :value="old('other_goal', $customGoal)" />
            <x-input-error class="mt-2" :messages="$errors->get('other_goal')" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('messages.save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >{{ __('messages.profile_saved') }}</p>
            @endif
        </div>
    </form>
</section>
