@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex flex-wrap items-center justify-between gap-3 text-sm">
        <p class="text-ink-500">Showing <span class="font-medium text-ink-800">{{ $paginator->firstItem() }}</span>–<span class="font-medium text-ink-800">{{ $paginator->lastItem() }}</span> of <span class="font-medium text-ink-800">{{ $paginator->total() }}</span></p>
        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="btn-icon opacity-40"><x-icon name="chevron-left" /></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-icon"><x-icon name="chevron-left" /></a>
            @endif
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-ink-400">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="flex h-9 min-w-9 items-center justify-center rounded-full bg-blush-700 px-3 font-medium text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="flex h-9 min-w-9 items-center justify-center rounded-full px-3 text-ink-700 hover:bg-beige-100">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-icon"><x-icon name="chevron-right" /></a>
            @else
                <span class="btn-icon opacity-40"><x-icon name="chevron-right" /></span>
            @endif
        </div>
    </nav>
@endif
