@extends('layouts.public')
@section('title', $category ? $category->name.' Designs' : 'Design Gallery')
@section('description', $category?->description ?: 'Browse our latest blouse, lehenga, gown, kurti and bridal designs.')

@section('content')
    @include('partials.page-hero', [
        'eyebrow' => $category ? 'Collection' : 'Inspiration',
        'title' => $category ? e($category->name).' <em class="text-blush-700">Designs</em>' : 'Design <em class="text-blush-700">Gallery</em>',
        'crumb' => $category?->name ?? 'Design Gallery',
        'subtitle' => $category?->tagline ?: 'Browse our work and request a similar outfit — stitched to your measurements.',
    ])

    <section class="mx-auto max-w-7xl px-6 py-14">
        <div class="-mx-6 mb-6 flex gap-2 overflow-x-auto px-6 pb-2">
            <a href="{{ route('gallery.index') }}" @class(['btn btn-sm shrink-0', 'btn-primary' => ! $category, 'btn-outline' => $category])>All</a>
            @foreach($categories as $c)
                <a href="{{ route('gallery.category', $c) }}" @class(['btn btn-sm shrink-0', 'btn-primary' => $category?->is($c), 'btn-outline' => ! $category?->is($c)])>{{ $c->name }}</a>
            @endforeach
        </div>

        <form method="GET" class="mb-10 flex flex-wrap gap-3">
            <div class="relative min-w-[220px] flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-ink-400" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search by name, code or style…" class="input rounded-full pl-11">
            </div>
            <select name="sort" class="input w-auto rounded-full" onchange="this.form.submit()">
                <option value="">Featured first</option>
                <option value="price_low" @selected(request('sort') === 'price_low')>Price: low to high</option>
                <option value="price_high" @selected(request('sort') === 'price_high')>Price: high to low</option>
            </select>
            <label class="flex items-center gap-2 rounded-full border border-beige-200 bg-white px-4 text-sm"><input type="checkbox" name="featured" value="1" class="checkbox" @checked(request('featured')) onchange="this.form.submit()"> Featured only</label>
            <button class="btn btn-dark">Search</button>
        </form>

        @if($designs->isNotEmpty())
            <div class="grid grid-cols-2 gap-4 sm:gap-6 md:grid-cols-3 lg:grid-cols-4">
                @foreach($designs as $design)
                    @include('partials.design-card', ['design' => $design])
                @endforeach
            </div>
            <div class="mt-12">{{ $designs->links() }}</div>
        @else
            <div class="card"><x-empty-state icon="images" title="No designs found" message="Try a different search, or share your own reference with us on WhatsApp.">
                <a href="{{ route('gallery.index') }}" class="btn btn-outline">View all designs</a>
            </x-empty-state></div>
        @endif
    </section>
@endsection
