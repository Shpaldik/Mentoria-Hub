@props([
    'course',
    'class' => 'h-48 w-full',
])

@if($course->cover_image_url)
    <img src="{{ $course->cover_image_url }}" alt="{{ $course->title }}" {{ $attributes->merge(['class' => $class.' object-cover']) }}>
@else
    <div {{ $attributes->merge(['class' => $class.' grid place-items-center overflow-hidden bg-gradient-to-br from-[#0a0a0f] via-violet-950 to-violet-600 text-white']) }}>
        <div class="text-center">
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-white/10 shadow-glow ring-1 ring-white/20">
                <i data-lucide="book-open-check" class="h-8 w-8 text-violet-100"></i>
            </span>
            <div class="mt-4 px-6 font-display text-xl font-bold">{{ $course->title }}</div>
        </div>
    </div>
@endif
