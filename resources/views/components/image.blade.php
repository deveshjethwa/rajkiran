@props(['src' => null, 'alt' => '', 'icon' => 'flower-2', 'caption' => false])
@if($src)
    <img src="{{ $src }}" alt="{{ $alt }}" loading="lazy" decoding="async" {{ $attributes->merge(['class' => 'object-cover']) }}>
@else
    {{-- Decorative stand-in until a photo is uploaded from the admin panel. --}}
    <div {{ $attributes->merge(['class' => 'art-placeholder relative flex items-center justify-center overflow-hidden text-blush-500']) }} role="img" aria-label="{{ $alt }}">
        <svg class="absolute inset-0 h-full w-full opacity-60" viewBox="0 0 200 260" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            <path d="M-10 70 C 40 30, 80 110, 130 60 S 210 40, 220 90" fill="none" stroke="#dfc07a" stroke-width=".8" stroke-dasharray="4 5" />
            <path d="M-10 200 C 50 160, 90 240, 140 190 S 200 170, 220 210" fill="none" stroke="#e8aab3" stroke-width=".8" stroke-dasharray="4 5" />
            <circle cx="160" cy="40" r="26" fill="none" stroke="#ecd8a4" stroke-width=".6" />
        </svg>
        <span class="relative flex flex-col items-center gap-2 text-center">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-white/60 shadow-sm ring-1 ring-gold-200 backdrop-blur"><x-icon :name="$icon" class="h-6 w-6" /></span>
            @if($caption && $alt)<span class="max-w-[80%] font-display text-lg leading-tight text-blush-800">{{ $alt }}</span>@endif
        </span>
    </div>
@endif
