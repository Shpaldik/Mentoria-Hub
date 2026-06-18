<x-app-layout>
    <section class="py-14 sm:py-20">
        <div class="mh-container max-w-4xl">
            <div class="mb-10">
                <span class="mh-badge">{{ __('messages.brand') }}</span>
                <h1 class="mt-5 font-display text-4xl font-bold sm:text-5xl">{{ __('messages.onboarding_title') }}</h1>
                <p class="mt-4 text-lg leading-8 text-zinc-600 dark:text-zinc-400">{{ __('messages.onboarding_subtitle') }}</p>
            </div>

            <form method="POST" action="{{ route('onboarding.store') }}" x-data="{ step: 1 }" class="mh-card">
                @csrf

                <div class="mb-8 grid grid-cols-4 gap-3">
                    @foreach([1, 2, 3, 4] as $number)
                        <div class="h-2 rounded-full" :class="step >= {{ $number }} ? 'bg-violet-600' : 'bg-zinc-200 dark:bg-white/10'"></div>
                    @endforeach
                </div>

                <div x-show="step === 1" x-transition>
                    <h2 class="text-2xl font-bold">{{ __('messages.choose_grade') }}</h2>
                    <div class="mt-6 grid gap-3 sm:grid-cols-4">
                        @foreach([8, 9, 10, 11] as $grade)
                            <label class="cursor-pointer rounded-2xl border border-zinc-200 p-5 text-center transition hover:border-violet-300 dark:border-white/10">
                                <input type="radio" name="grade" value="{{ $grade }}" class="sr-only peer" @checked(old('grade') == $grade)>
                                <span class="block rounded-xl py-4 text-3xl font-bold peer-checked:bg-violet-600 peer-checked:text-white">{{ $grade }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('grade')" class="mt-3" />
                </div>

                <div x-cloak x-show="step === 2" x-transition>
                    <h2 class="text-2xl font-bold">{{ __('messages.choose_interests') }}</h2>
                    <div class="mt-6 grid gap-3 sm:grid-cols-2">
                        @foreach($interests as $interest)
                            <label class="flex cursor-pointer items-center gap-3 rounded-2xl border border-zinc-200 p-4 transition hover:border-violet-300 dark:border-white/10">
                                <input type="checkbox" name="interests[]" value="{{ $interest }}" class="rounded border-zinc-300 text-violet-600 focus:ring-violet-500" @checked(in_array($interest, old('interests', []), true))>
                                <span class="font-semibold">{{ $interest }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('interests')" class="mt-3" />
                </div>

                <div x-cloak x-show="step === 3" x-transition>
                    <h2 class="text-2xl font-bold">{{ __('messages.choose_subjects') }}</h2>
                    <div class="mt-6 grid gap-3 sm:grid-cols-2">
                        @foreach($subjects as $subject)
                            <label class="flex cursor-pointer items-center gap-3 rounded-2xl border border-zinc-200 p-4 transition hover:border-violet-300 dark:border-white/10">
                                <input type="checkbox" name="subjects[]" value="{{ $subject }}" class="rounded border-zinc-300 text-violet-600 focus:ring-violet-500" @checked(in_array($subject, old('subjects', []), true))>
                                <span class="font-semibold">{{ $subject }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('subjects')" class="mt-3" />
                </div>

                <div x-cloak x-show="step === 4" x-transition>
                    <h2 class="text-2xl font-bold">{{ __('messages.choose_goals') }}</h2>
                    <div class="mt-6 grid gap-3 sm:grid-cols-2">
                        @foreach($goals as $goal)
                            <label class="flex cursor-pointer items-center gap-3 rounded-2xl border border-zinc-200 p-4 transition hover:border-violet-300 dark:border-white/10">
                                <input type="checkbox" name="goals[]" value="{{ $goal }}" class="rounded border-zinc-300 text-violet-600 focus:ring-violet-500" @checked(in_array($goal, old('goals', []), true))>
                                <span class="font-semibold">{{ __('messages.goals.'.$goal) }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div class="mt-5">
                        <label for="other_goal" class="mh-label">{{ __('messages.other_goal') }}</label>
                        <input id="other_goal" name="other_goal" value="{{ old('other_goal') }}" class="mh-input mt-2">
                    </div>
                    <x-input-error :messages="$errors->get('goals')" class="mt-3" />
                </div>

                <div class="mt-10 flex items-center justify-between">
                    <button type="button" x-show="step > 1" @click="step--" class="mh-button-secondary">
                        <i data-lucide="arrow-left" class="h-4 w-4"></i>
                        {{ __('messages.back') }}
                    </button>
                    <span x-show="step === 1"></span>

                    <button type="button" x-show="step < 4" @click="step++" class="mh-button-primary">
                        {{ __('messages.next') }}
                        <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    </button>
                    <button type="submit" x-show="step === 4" class="mh-button-primary">
                        {{ __('messages.finish') }}
                    </button>
                </div>
            </form>
        </div>
    </section>
</x-app-layout>
