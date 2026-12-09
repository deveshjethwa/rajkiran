@props(['name', 'title' => null, 'maxWidth' => 'lg'])
@php $widths = ['sm' => 'max-w-sm', 'md' => 'max-w-md', 'lg' => 'max-w-lg', 'xl' => 'max-w-xl', '2xl' => 'max-w-2xl']; @endphp
<div x-data="{ open: false }" x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true" x-on:close-modal.window="open = false" x-on:keydown.escape.window="open = false" x-cloak>
    <div x-show="open" x-transition.opacity class="fixed inset-0 z-50 bg-ink-900/40 backdrop-blur-sm" x-on:click="open = false"></div>
    <div x-show="open" x-transition class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center" x-on:click.self="open = false">
        <div class="card w-full {{ $widths[$maxWidth] ?? 'max-w-lg' }} max-h-[90vh] overflow-y-auto">
            <div class="card-header">
                <h3 class="card-title">{{ $title }}</h3>
                <button type="button" class="btn-icon" x-on:click="open = false"><x-icon name="x" /></button>
            </div>
            <div class="card-body">{{ $slot }}</div>
        </div>
    </div>
</div>
