@extends('layouts.admin')
@section('title', $banner->exists ? 'Edit Banner' : 'Add Banner')

@section('content')
    <x-page-header :title="$banner->exists ? 'Edit Banner' : 'Add Banner'" :back="route('admin.banners.index')" />
    <form method="POST" enctype="multipart/form-data" action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if($banner->exists) @method('PUT') @endif
        <div class="card lg:col-span-2"><div class="card-body grid gap-5 sm:grid-cols-2">
            <x-input name="eyebrow" label="Small heading" :value="$banner->eyebrow" placeholder="New Bridal Collection" />
            <x-input name="title" label="Headline" :value="$banner->title" required />
            <x-textarea name="subtitle" label="Sub-text" :value="$banner->subtitle" rows="2" wrapper-class="sm:col-span-2" />
            <x-input name="button_text" label="Button text" :value="$banner->button_text" />
            <x-input name="button_link" label="Button link" :value="$banner->button_link" placeholder="/design-gallery" />
        </div></div>
        <div class="space-y-6">
            <div class="card"><div class="card-body space-y-4">
                <x-image :src="$banner->image ? Storage::disk('public')->url($banner->image) : null" alt="Banner" class="aspect-[21/9] w-full rounded-xl" />
                <x-input name="image" type="file" label="Banner image" accept="image/*" help="Wide landscape photo, at least 1600px." />
                <x-input name="sort_order" type="number" min="0" label="Sort order" :value="$banner->sort_order ?? 0" />
                <x-checkbox name="is_active" label="Active" :checked="$banner->is_active" />
            </div></div>
            <button class="btn btn-primary btn-lg w-full"><x-icon name="save" /> Save banner</button>
        </div>
    </form>
@endsection
