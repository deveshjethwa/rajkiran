@props(['label', 'value', 'icon' => 'sparkles', 'tone' => 'blush', 'href' => null, 'hint' => null])
@php
    $tones = [
        'blush' => 'from-blush-100 to-blush-50 text-blush-700',
        'gold' => 'from-gold-100 to-cream-100 text-gold-600',
        'emerald' => 'from-emerald-100 to-emerald-50 text-emerald-700',
        'sky' => 'from-sky-100 to-sky-50 text-sky-700',
        'violet' => 'from-violet-100 to-violet-50 text-violet-700',
        'amber' => 'from-amber-100 to-amber-50 text-amber-700',
        'rose' => 'from-rose-100 to-rose-50 text-rose-700',
        'teal' => 'from-teal-100 to-teal-50 text-teal-700',
    ];
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'card group flex items-center gap-4 p-4 transition hover:-translate-y-0.5 hover:shadow-soft']) }}>
    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br {{ $tones[$tone] ?? $tones['blush'] }}">
        <x-icon :name="$icon" class="h-5 w-5" />
    </span>
    <span class="min-w-0">
        <span class="block truncate text-[11px] font-medium uppercase tracking-[0.14em] text-ink-400">{{ $label }}</span>
        <span class="mt-0.5 block truncate font-display text-2xl font-semibold text-ink-900">{{ $value }}</span>
        @if($hint)<span class="block truncate text-xs text-ink-400">{{ $hint }}</span>@endif
    </span>
</{{ $tag }}>
