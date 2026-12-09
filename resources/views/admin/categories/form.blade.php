@extends('layouts.admin')
@section('title', $category->exists ? 'Edit '.$category->name : 'Add Category')

@section('content')
    <x-page-header :title="$category->exists ? 'Edit Category' : 'Add Category'" :back="route('admin.categories.index')" />
    <form method="POST" enctype="multipart/form-data" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if($category->exists) @method('PUT') @endif
        <div class="card lg:col-span-2"><div class="card-body grid gap-5 sm:grid-cols-2">
            <x-input name="name" label="Name" :value="$category->name" required />
            <x-input name="slug" label="URL slug" :value="$category->slug" help="Leave blank to generate from the name." />
            <x-input name="tagline" label="Tagline" :value="$category->tagline" wrapper-class="sm:col-span-2" />
            <x-textarea name="description" label="Description (shown on category page, used for SEO)" :value="$category->description" rows="4" wrapper-class="sm:col-span-2" />
        </div></div>
        <div class="space-y-6">
            <div class="card"><div class="card-body space-y-4">
                <x-image :src="$category->image ? Storage::disk('public')->url($category->image) : null" alt="Cover" class="aspect-[4/5] w-full rounded-xl" />
                <x-input name="image" type="file" label="Cover image" accept="image/*" />
                <x-input name="sort_order" type="number" label="Sort order" :value="$category->sort_order ?? 0" min="0" />
                <x-checkbox name="show_in_menu" label="Show in website menu" :checked="$category->show_in_menu" />
                <x-checkbox name="is_active" label="Active" :checked="$category->is_active" />
            </div></div>
            <button class="btn btn-primary btn-lg w-full"><x-icon name="save" /> Save category</button>
        </div>
    </form>
@endsection
