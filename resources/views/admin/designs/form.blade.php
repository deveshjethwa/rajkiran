@extends('layouts.admin')
@section('title', $design->exists ? 'Edit '.$design->title : 'Add Design')

@section('content')
    <x-page-header :title="$design->exists ? 'Edit Design' : 'Add Design'" :back="route('admin.designs.index')">
        @if($design->exists && $design->is_active)<a href="{{ route('gallery.show', $design) }}" target="_blank" class="btn btn-outline"><x-icon name="external-link" /> View on website</a>@endif
    </x-page-header>
    <form method="POST" enctype="multipart/form-data" action="{{ $design->exists ? route('admin.designs.update', $design) : route('admin.designs.store') }}" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if($design->exists) @method('PUT') @endif
        <div class="space-y-6 lg:col-span-2">
            <div class="card"><div class="card-body grid gap-5 sm:grid-cols-2">
                <x-input name="title" label="Design title" :value="$design->title" required wrapper-class="sm:col-span-2" />
                <x-input name="design_code" label="Design code" :value="$design->design_code" placeholder="BL-101" />
                <x-input name="slug" label="URL slug" :value="$design->slug" help="Auto-generated if blank." />
                <x-select name="category_id" label="Category" :options="$categories->pluck('name', 'id')" :value="$design->category_id" placeholder="Select category" />
                <x-select name="service_id" label="Related service" :options="$services->pluck('name', 'id')" :value="$design->service_id" placeholder="None" />
                <x-input name="price_from" type="number" step="0.01" min="0" label="Stitching from ₹" :value="$design->price_from" />
                <x-input name="estimated_days" type="number" min="0" label="Estimated days" :value="$design->estimated_days" />
                <x-input name="tags" label="Tags" :value="$design->tags" placeholder="bridal, back neck, latkan" wrapper-class="sm:col-span-2" />
                <x-textarea name="description" label="Description" :value="$design->description" rows="5" wrapper-class="sm:col-span-2" />
            </div></div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Photos</h2></div>
                <div class="card-body space-y-4">
                    @if($design->exists && $design->images->isNotEmpty())
                        <div class="grid grid-cols-3 gap-3 sm:grid-cols-5">
                            @foreach($design->images as $image)
                                <div class="relative">
                                    <img src="{{ $image->url() }}" alt="" class="aspect-[3/4] w-full rounded-xl object-cover">
                                    <input type="number" name="image_order[{{ $image->id }}]" value="{{ $image->sort_order }}" class="input mt-1 py-1 text-xs" title="Order (lowest is cover)">
                                    @if($loop->first)<span class="absolute left-1.5 top-1.5 rounded-full bg-gold-400 px-2 py-0.5 text-[10px] text-white">Cover</span>@endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <x-input name="images[]" type="file" label="{{ $design->exists ? 'Add more photos' : 'Upload photos' }}" multiple accept="image/jpeg,image/png,image/webp" :required="! $design->exists" help="Up to 12 photos, 6 MB each. Photos are resized and optimised automatically." />
                    @error('images')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>
        <div class="space-y-6">
            <div class="card"><div class="card-body space-y-4">
                <x-input name="sort_order" type="number" min="0" label="Sort order" :value="$design->sort_order ?? 0" />
                <x-checkbox name="is_featured" label="Featured" help="Shown on the homepage." :checked="$design->is_featured" />
                <x-checkbox name="is_active" label="Visible on website" :checked="$design->is_active" />
            </div></div>
            <button class="btn btn-primary btn-lg w-full"><x-icon name="save" /> Save design</button>
            @if($design->exists && $design->images->isNotEmpty())
                <div class="card p-4">
                    <p class="label">Remove photos</p>
                    <div class="grid grid-cols-4 gap-2">
                        @foreach($design->images as $image)
                            <button type="submit" form="del-img-{{ $image->id }}" class="group relative"><img src="{{ $image->url() }}" class="aspect-square w-full rounded-lg object-cover" alt=""><span class="absolute inset-0 hidden items-center justify-center rounded-lg bg-rose-600/70 text-white group-hover:flex"><x-icon name="trash-2" /></span></button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </form>

    @if($design->exists)
        @foreach($design->images as $image)
            <form method="POST" action="{{ route('admin.designs.images.destroy', $image) }}" data-ajax data-confirm="Remove this photo?" class="hidden" id="del-img-{{ $image->id }}">@csrf @method('DELETE')</form>
        @endforeach
    @endif
@endsection
