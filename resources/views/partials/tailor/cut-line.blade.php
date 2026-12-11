{{-- A dashed "cut here" line that the shears snip along as the page scrolls. --}}
<div class="cutline {{ $class ?? '' }}" data-cutline aria-hidden="true">
    <span class="cutline-track"></span>
    <span class="cutline-cut"></span>
    <span class="cutline-label">{{ $label ?? 'Cut to your measure' }}</span>
    <span class="cutline-shears">@include('partials.tailor.scissors', ['class' => 'h-full w-full'])</span>
</div>
