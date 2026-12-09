@extends('layouts.admin')
@section('title', $testimonial->exists ? 'Edit Testimonial' : 'Add Testimonial')

@section('content')
    <x-page-header :title="$testimonial->exists ? 'Edit Testimonial' : 'Add Testimonial'" :back="route('admin.testimonials.index')" />
    <form method="POST" enctype="multipart/form-data" action="{{ $testimonial->exists ? route('admin.testimonials.update', $testimonial) : route('admin.testimonials.store') }}" class="card max-w-3xl">
        @csrf
        @if($testimonial->exists) @method('PUT') @endif
        <div class="card-body grid gap-5 sm:grid-cols-2">
            <x-input name="name" label="Customer name" :value="$testimonial->name" required />
            <x-input name="location" label="City / area" :value="$testimonial->location" />
            <x-input name="outfit" label="Outfit" :value="$testimonial->outfit" placeholder="Bridal lehenga" />
            <x-select name="rating" label="Rating" :options="[5 => '★★★★★', 4 => '★★★★', 3 => '★★★', 2 => '★★', 1 => '★']" :value="$testimonial->rating" />
            <x-textarea name="content" label="Testimonial" :value="$testimonial->content" rows="4" required wrapper-class="sm:col-span-2" />
            <x-input name="photo" type="file" label="Photo (optional)" accept="image/*" />
            <x-input name="sort_order" type="number" min="0" label="Sort order" :value="$testimonial->sort_order ?? 0" />
            <div class="sm:col-span-2"><x-checkbox name="is_active" label="Show on website" :checked="$testimonial->is_active" /></div>
            <div class="sm:col-span-2"><button class="btn btn-primary"><x-icon name="save" /> Save</button></div>
        </div>
    </form>
@endsection
