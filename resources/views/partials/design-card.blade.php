<a href="{{ route('gallery.show', $design) }}" class="group block">
    <div class="relative aspect-[3/4] overflow-hidden rounded-2xl bg-beige-100 shadow-card transition-shadow duration-500 group-hover:shadow-soft" data-tilt="9">
        <x-image :src="$design->coverImage?->url()" :alt="$design->title" :art="[$design->category?->name, $design->title]" class="h-full w-full transition duration-700 group-hover:scale-105" />
        <div class="absolute inset-0 bg-gradient-to-t from-ink-900/75 via-ink-900/0 to-transparent opacity-80 transition group-hover:opacity-100"></div>
        @if($design->is_featured)
            <span class="tilt-pop absolute left-3 top-3 rounded-full bg-gold-400/95 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-widest text-white">Featured</span>
        @endif
        <div class="tilt-pop absolute inset-x-0 bottom-0 p-4 text-cream-50">
            @if($design->category)<p class="text-[10px] uppercase tracking-[0.25em] text-gold-200">{{ $design->category->name }}</p>@endif
            <h3 class="mt-1 font-display text-xl font-semibold leading-tight">{{ $design->title }}</h3>
            @if($design->price_from)<p class="mt-1 text-sm text-cream-200">Stitching from @money($design->price_from)</p>@endif
        </div>
        <span class="tilt-glare"></span>
    </div>
</a>
