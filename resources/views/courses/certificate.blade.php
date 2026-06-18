<x-app-layout>
    <section class="py-12 sm:py-16">
        <div class="mh-container">
            <div class="mb-6 flex flex-col gap-3 print:hidden sm:flex-row sm:items-center sm:justify-between">
                <a href="{{ route('dashboard') }}" class="text-sm font-bold text-violet-600 dark:text-violet-300">
                    {{ __('messages.nav_dashboard') }}
                </a>
                <button type="button" onclick="window.print()" class="mh-button-primary">
                    <i data-lucide="printer" class="h-4 w-4"></i>
                    {{ __('messages.print_certificate') }}
                </button>
            </div>

            <article class="relative overflow-hidden rounded-[2rem] border border-zinc-200 bg-white p-8 shadow-2xl dark:border-white/10 dark:bg-zinc-950 sm:p-12 print:rounded-none print:border-0 print:shadow-none">
                <div class="absolute inset-x-0 top-0 h-3 bg-gradient-to-r from-violet-600 via-emerald-500 to-amber-400"></div>
                <div class="absolute -right-20 -top-20 h-56 w-56 rounded-full border-[34px] border-violet-100 dark:border-violet-500/10"></div>
                <div class="absolute -bottom-24 -left-24 h-64 w-64 rounded-full border-[38px] border-emerald-100 dark:border-emerald-500/10"></div>

                <div class="relative mx-auto max-w-4xl text-center">
                    <div class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-violet-600 text-white shadow-glow">
                        <i data-lucide="award" class="h-8 w-8"></i>
                    </div>
                    <p class="mt-8 text-sm font-bold uppercase text-zinc-500 dark:text-zinc-400">{{ __('messages.certificate_of_completion') }}</p>
                    <h1 class="mt-4 font-display text-4xl font-bold sm:text-6xl">{{ __('messages.brand') }}</h1>

                    <p class="mt-10 text-lg text-zinc-600 dark:text-zinc-300">{{ __('messages.certificate_presented_to') }}</p>
                    <div class="mt-4 border-y border-zinc-200 py-6 font-display text-4xl font-bold dark:border-white/10">{{ $user->name }}</div>

                    <p class="mx-auto mt-8 max-w-2xl text-lg leading-8 text-zinc-600 dark:text-zinc-300">
                        {{ __('messages.certificate_completed_course') }}
                    </p>
                    <h2 class="mt-5 font-display text-3xl font-bold text-violet-700 dark:text-violet-300">{{ $course->title }}</h2>

                    <div class="mt-12 grid gap-6 text-left sm:grid-cols-3">
                        <div class="rounded-2xl bg-zinc-100 p-5 dark:bg-white/10">
                            <div class="text-xs font-bold uppercase text-zinc-500">{{ __('messages.progress') }}</div>
                            <div class="mt-2 text-2xl font-bold">{{ $enrollment->progress }}%</div>
                        </div>
                        <div class="rounded-2xl bg-zinc-100 p-5 dark:bg-white/10">
                            <div class="text-xs font-bold uppercase text-zinc-500">{{ __('messages.lessons') }}</div>
                            <div class="mt-2 text-2xl font-bold">{{ $course->lessons()->count() }}</div>
                        </div>
                        <div class="rounded-2xl bg-zinc-100 p-5 dark:bg-white/10">
                            <div class="text-xs font-bold uppercase text-zinc-500">{{ __('messages.issued') }}</div>
                            <div class="mt-2 text-2xl font-bold">{{ $issuedAt->translatedFormat('d M Y') }}</div>
                        </div>
                    </div>

                    <div class="mt-12 flex flex-col items-center justify-between gap-6 border-t border-zinc-200 pt-8 dark:border-white/10 sm:flex-row">
                        <div class="text-left">
                            <div class="font-display text-xl font-bold">{{ __('messages.brand') }}</div>
                            <div class="mt-1 text-sm text-zinc-500">{{ __('messages.certificate_signature') }}</div>
                        </div>
                        <div class="rounded-full border border-zinc-200 px-5 py-2 text-sm font-bold text-zinc-600 dark:border-white/10 dark:text-zinc-300">
                            ID: MH-{{ str_pad((string) $user->id, 4, '0', STR_PAD_LEFT) }}-{{ str_pad((string) $course->id, 4, '0', STR_PAD_LEFT) }}
                        </div>
                    </div>
                </div>
            </article>
        </div>
    </section>
</x-app-layout>
