@extends('layouts.admin')
@section('title', $service->exists ? 'Edit '.$service->name : 'Add Service')

@section('content')
    <x-page-header :title="$service->exists ? 'Edit Service' : 'Add Service'" :back="route('admin.services.index')" />
    <form method="POST" enctype="multipart/form-data" action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if($service->exists) @method('PUT') @endif
        <div class="card lg:col-span-2"><div class="card-body grid gap-5 sm:grid-cols-2">
            <x-input name="name" label="Service name" :value="$service->name" required />
            <x-input name="slug" label="URL slug" :value="$service->slug" help="Leave blank to generate automatically." />
            <x-select name="category_id" label="Category" :options="$categories->pluck('name', 'id')" :value="$service->category_id" placeholder="None (general service)" />
            <x-input name="icon" label="Icon" :value="$service->icon" help="Lucide icon name, e.g. scissors, sparkles, crown, gem, heart." />
            <x-input name="base_price" type="number" step="0.01" min="0" label="Base price ₹" :value="$service->base_price ?? 0" required />
            <x-input name="price_label" label="Price label" :value="$service->price_label" placeholder="Starting at" />
            <x-input name="estimated_days" type="number" min="0" label="Estimated completion (days)" :value="$service->estimated_days" />
            <x-input name="sort_order" type="number" min="0" label="Sort order" :value="$service->sort_order ?? 0" />
            <x-textarea name="short_description" label="Short description" :value="$service->short_description" rows="2" wrapper-class="sm:col-span-2" />
            <x-textarea name="description" label="Full description" :value="$service->description" rows="6" wrapper-class="sm:col-span-2" />
        </div></div>
        <div class="space-y-6">
            <div class="card"><div class="card-body space-y-4">
                <x-image :src="$service->image ? Storage::disk('public')->url($service->image) : null" alt="Service" class="aspect-[16/10] w-full rounded-xl" />
                <x-input name="image" type="file" label="Image" accept="image/*" />
                <x-checkbox name="is_featured" label="Feature on homepage" :checked="$service->is_featured" />
                <x-checkbox name="is_active" label="Active" :checked="$service->is_active" />
            </div></div>
            <button class="btn btn-primary btn-lg w-full"><x-icon name="save" /> Save service</button>
        </div>
    </form>
@endsection
