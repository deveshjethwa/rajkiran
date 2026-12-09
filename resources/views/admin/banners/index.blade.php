@extends('layouts.admin')
@section('title', 'Homepage Banners')

@section('content')
    <x-page-header title="Homepage Banners" subtitle="Hero slides shown at the top of the homepage. With no active banners, an elegant default hero is shown.">
        <a href="{{ route('admin.banners.create') }}" class="btn btn-primary"><x-icon name="plus" /> Add Banner</a>
    </x-page-header>
    <div class="grid gap-4 md:grid-cols-2">
        @forelse($banners as $banner)
            <div class="card overflow-hidden">
                <div class="relative">
                    <x-image :src="$banner->image ? Storage::disk('public')->url($banner->image) : null" :alt="$banner->title" class="aspect-[21/9] w-full" />
                    <div class="absolute inset-0 flex flex-col justify-end bg-gradient-to-t from-ink-900/70 to-transparent p-5 text-cream-50">
                        @if($banner->eyebrow)<p class="text-xs uppercase tracking-widest text-gold-200">{{ $banner->eyebrow }}</p>@endif
                        <p class="font-display text-2xl font-semibold">{{ $banner->title }}</p>
                    </div>
                </div>
                <div class="flex items-center justify-between p-4">
                    <div class="flex items-center gap-3"><x-toggle :url="route('admin.toggle', ['banners', $banner->id])" :checked="$banner->is_active" /><span class="text-xs text-ink-400">Order {{ $banner->sort_order }}</span></div>
                    <div><a href="{{ route('admin.banners.edit', $banner) }}" class="btn-icon"><x-icon name="pencil" /></a><x-delete-button :url="route('admin.banners.destroy', $banner)" /></div>
                </div>
            </div>
        @empty
            <div class="card md:col-span-2"><x-empty-state icon="image" title="No banners" message="Add a banner with a beautiful photo to personalise your homepage."><a href="{{ route('admin.banners.create') }}" class="btn btn-primary">Add banner</a></x-empty-state></div>
        @endforelse
    </div>
@endsection
