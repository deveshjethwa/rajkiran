@props(['title', 'subtitle' => null, 'back' => null])
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        @if($back)
            <a href="{{ $back }}" class="mb-2 inline-flex items-center gap-1 text-xs font-medium uppercase tracking-wider text-ink-400 hover:text-blush-700"><x-icon name="arrow-left" class="h-3.5 w-3.5" /> Back</a>
        @endif
        <h1 class="font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ $title }}</h1>
        @if($subtitle)<p class="mt-1 text-sm text-ink-500">{{ $subtitle }}</p>@endif
    </div>
    @if($slot->isNotEmpty())<div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>@endif
</div>
