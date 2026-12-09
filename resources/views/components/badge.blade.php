@props(['color' => 'stone'])
@php
    $map = [
        'amber' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'sky' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'violet' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'orange' => 'bg-orange-50 text-orange-700 ring-orange-200',
        'teal' => 'bg-teal-50 text-teal-700 ring-teal-200',
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'rose' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'stone' => 'bg-stone-100 text-stone-600 ring-stone-200',
        'blush' => 'bg-blush-50 text-blush-700 ring-blush-200',
        'gold' => 'bg-gold-100 text-gold-600 ring-gold-200',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'badge '.($map[$color] ?? $map['stone'])]) }}>{{ $slot }}</span>
