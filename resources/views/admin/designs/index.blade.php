@extends('layouts.admin')
@section('title', 'Design Gallery')

@section('content')
    <x-page-header title="Design Gallery" :subtitle="$designs->total().' designs'">
        <a href="{{ route('admin.designs.create') }}" class="btn btn-primary"><x-icon name="plus" /> Add Design</a>
    </x-page-header>
    <div class="card mb-6 p-4">
        <x-search-bar placeholder="Title, code or tag…">
            <select name="category" class="input w-auto"><option value="">All categories</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select>
            <select name="status" class="input w-auto"><option value="">All</option><option value="featured" @selected(request('status') === 'featured')>Featured</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select>
        </x-search-bar>
    </div>
    @if($designs->isNotEmpty())
        <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
            @foreach($designs as $design)
                <div class="card overflow-hidden">
                    <a href="{{ route('admin.designs.edit', $design) }}" class="relative block"><x-image :src="$design->coverImage?->url()" :alt="$design->title" class="aspect-[3/4] w-full" />
                        <span class="absolute right-2 top-2 rounded-full bg-ink-900/70 px-2 py-0.5 text-[10px] text-white">{{ $design->images_count }} <x-icon name="image" class="inline h-3 w-3" /></span></a>
                    <div class="p-3">
                        <p class="truncate font-medium">{{ $design->title }}</p>
                        <p class="truncate text-xs text-ink-400">{{ $design->category?->name ?? 'Uncategorised' }} @if($design->design_code)· {{ $design->design_code }}@endif</p>
                        <div class="mt-3 flex items-center justify-between">
                            <div class="flex items-center gap-2" title="Active / Featured"><x-toggle :url="route('admin.toggle', ['designs', $design->id])" :checked="$design->is_active" label="Active" /><x-toggle :url="route('admin.toggle', ['designs', $design->id])" field="is_featured" :checked="$design->is_featured" label="Featured" /></div>
                            <x-delete-button :url="route('admin.designs.destroy', $design)" confirm="The design and all its photos will be deleted." />
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $designs->links() }}</div>
    @else
        <div class="card"><x-empty-state icon="images" title="No designs yet" message="Upload photos of your best work to build the website gallery."><a href="{{ route('admin.designs.create') }}" class="btn btn-primary">Add design</a></x-empty-state></div>
    @endif
    <p class="mt-3 text-xs text-ink-400">Toggles: first = active on website, second = featured on homepage.</p>
@endsection
