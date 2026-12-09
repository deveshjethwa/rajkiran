@props(['placeholder' => 'Search…'])
<form method="GET" {{ $attributes->merge(['class' => 'flex flex-wrap items-end gap-2']) }}>
    <div class="relative min-w-[220px] flex-1">
        <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-400" />
        <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $placeholder }}" class="input pl-10">
    </div>
    {{ $slot }}
    <button class="btn btn-dark"><x-icon name="filter" /> Filter</button>
    @if(collect(request()->except('page'))->filter()->isNotEmpty())
        <a href="{{ url()->current() }}" class="btn btn-ghost">Reset</a>
    @endif
</form>
