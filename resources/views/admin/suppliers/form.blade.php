@extends('layouts.admin')
@section('title', $supplier->exists ? 'Edit Supplier' : 'Add Supplier')

@section('content')
    <x-page-header :title="$supplier->exists ? 'Edit Supplier' : 'Add Supplier'" :back="route('admin.suppliers.index')" />
    <form method="POST" action="{{ $supplier->exists ? route('admin.suppliers.update', $supplier) : route('admin.suppliers.store') }}" class="card max-w-3xl">
        @csrf
        @if($supplier->exists) @method('PUT') @endif
        <div class="card-body grid gap-5 sm:grid-cols-2">
            <x-input name="name" label="Supplier name" :value="$supplier->name" required />
            <x-input name="contact_person" label="Contact person" :value="$supplier->contact_person" />
            <x-input name="phone" label="Phone" :value="$supplier->phone" />
            <x-input name="email" type="email" label="Email" :value="$supplier->email" />
            <x-input name="gstin" label="GSTIN" :value="$supplier->gstin" />
            <x-textarea name="address" label="Address" :value="$supplier->address" rows="2" wrapper-class="sm:col-span-2" />
            <x-textarea name="notes" label="Notes" :value="$supplier->notes" rows="2" wrapper-class="sm:col-span-2" />
            <div class="sm:col-span-2"><button class="btn btn-primary"><x-icon name="save" /> Save supplier</button></div>
        </div>
    </form>
@endsection
