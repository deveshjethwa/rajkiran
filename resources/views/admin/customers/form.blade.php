@extends('layouts.admin')
@section('title', $customer->exists ? 'Edit '.$customer->name : 'Add Customer')

@section('content')
    <x-page-header :title="$customer->exists ? 'Edit Customer' : 'Add Customer'" :subtitle="$customer->exists ? $customer->customer_code.' · '.$customer->name : 'A unique customer ID is generated automatically.'" :back="$customer->exists ? route('admin.customers.show', $customer) : route('admin.customers.index')" />

    <form method="POST" action="{{ $customer->exists ? route('admin.customers.update', $customer) : route('admin.customers.store') }}" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if($customer->exists) @method('PUT') @endif
        <div class="card lg:col-span-2">
            <div class="card-header"><h2 class="card-title">Customer details</h2></div>
            <div class="card-body grid gap-5 sm:grid-cols-2">
                <x-input name="name" label="Full name" :value="$customer->name" required wrapper-class="sm:col-span-2" />
                <x-input name="phone" type="tel" label="Mobile number" :value="$customer->phone" required />
                <x-input name="whatsapp" type="tel" label="WhatsApp number" :value="$customer->whatsapp" help="Leave blank if same as mobile." />
                <x-input name="email" type="email" label="Email" :value="$customer->email" wrapper-class="sm:col-span-2" />
                <x-textarea name="address" label="Address" :value="$customer->address" rows="2" wrapper-class="sm:col-span-2" />
                <x-input name="city" label="City" :value="$customer->city" />
                <x-input name="pincode" label="PIN code" :value="$customer->pincode" />
                <x-input name="birthday" type="date" label="Birthday" :value="$customer->birthday?->toDateString()" />
                <x-input name="anniversary" type="date" label="Anniversary" :value="$customer->anniversary?->toDateString()" />
            </div>
        </div>
        <div class="space-y-6">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Notes</h2></div>
                <div class="card-body space-y-4">
                    <x-textarea name="notes" label="Private notes" :value="$customer->notes" rows="5" help="Preferences, fitting remarks, fabric likes…" />
                    <x-checkbox name="is_active" label="Active customer" :checked="$customer->is_active ?? true" />
                </div>
            </div>
            <button class="btn btn-primary btn-lg w-full"><x-icon name="save" /> {{ $customer->exists ? 'Save changes' : 'Create customer' }}</button>
        </div>
    </form>
@endsection
