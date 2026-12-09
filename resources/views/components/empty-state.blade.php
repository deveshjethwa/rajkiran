@props(['icon' => 'sparkles', 'title' => 'Nothing here yet', 'message' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-14 text-center']) }}>
    <span class="mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-gradient-to-br from-blush-100 to-gold-100 text-blush-700">
        <x-icon :name="$icon" class="h-7 w-7" />
    </span>
    <h3 class="font-display text-2xl font-semibold text-ink-900">{{ $title }}</h3>
    @if($message)<p class="mt-1 max-w-sm text-sm text-ink-500">{{ $message }}</p>@endif
    @if($slot->isNotEmpty())<div class="mt-5 flex flex-wrap justify-center gap-2">{{ $slot }}</div>@endif
</div>
