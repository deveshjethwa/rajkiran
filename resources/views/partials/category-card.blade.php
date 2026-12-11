{{-- Collection card: uploaded category photo, else the matching garment illustration. --}}
<a href="{{ route('gallery.category', $category) }}" class="group block" data-reveal style="--i: {{ $index % 4 }}">
    <div class="relative aspect-[3/4] overflow-hidden rounded-2xl shadow-card transition-shadow duration-500 group-hover:shadow-soft" data-tilt="9">
        <x-image :src="$category->image ? Storage::disk('public')->url($category->image) : null" :alt="$category->name" :art="$category->name" class="h-full w-full transition duration-700 group-hover:scale-105" />
        <div class="absolute inset-0 bg-gradient-to-t from-ink-900/70 via-ink-900/0 to-transparent"></div>
        <div class="tilt-pop absolute inset-x-0 bottom-0 p-4 text-cream-50">
            <h3 class="font-display text-2xl font-semibold leading-tight">{{ $category->name }}</h3>
            @if($category->tagline)<p class="mt-1 text-xs text-cream-200/90">{{ $category->tagline }}</p>@endif
        </div>
        <span class="tilt-glare"></span>
    </div>
</a>
