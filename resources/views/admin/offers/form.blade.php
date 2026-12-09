@extends('layouts.admin')
@section('title', $offer->exists ? 'Edit Offer' : 'Add Offer')

@section('content')
    <x-page-header :title="$offer->exists ? 'Edit Offer' : 'Add Offer'" :back="route('admin.offers.index')" />
    <form method="POST" enctype="multipart/form-data" action="{{ $offer->exists ? route('admin.offers.update', $offer) : route('admin.offers.store') }}" class="card max-w-3xl">
        @csrf
        @if($offer->exists) @method('PUT') @endif
        <div class="card-body grid gap-5 sm:grid-cols-2">
            <x-input name="title" label="Title" :value="$offer->title" required />
            <x-input name="badge" label="Badge" :value="$offer->badge" placeholder="10% OFF" />
            <x-textarea name="description" label="Description" :value="$offer->description" rows="3" wrapper-class="sm:col-span-2" />
            <x-input name="valid_from" type="date" label="Valid from" :value="$offer->valid_from?->toDateString()" />
            <x-input name="valid_until" type="date" label="Valid until" :value="$offer->valid_until?->toDateString()" />
            <x-input name="button_text" label="Button text" :value="$offer->button_text" placeholder="Book now" />
            <x-input name="button_link" label="Button link" :value="$offer->button_link" placeholder="/book-appointment" />
            <x-input name="image" type="file" label="Background image (optional)" accept="image/*" />
            <div class="flex items-end"><x-checkbox name="is_active" label="Active" :checked="$offer->is_active" /></div>
            <div class="sm:col-span-2"><button class="btn btn-primary"><x-icon name="save" /> Save offer</button></div>
        </div>
    </form>
@endsection
