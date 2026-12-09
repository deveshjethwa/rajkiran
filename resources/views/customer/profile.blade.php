@extends('layouts.portal')
@section('title', 'My Profile')

@section('content')
    <x-page-header title="My Profile" />
    <div class="grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('customer.profile.update') }}" class="card">
            @csrf @method('PUT')
            <div class="card-header"><h2 class="card-title">Personal details</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-2">
                <x-input name="name" label="Name" :value="$customer->name" required wrapper-class="sm:col-span-2" />
                <x-input name="email" type="email" label="Email" :value="$user->email" required />
                <x-input name="phone" label="Mobile" :value="$customer->phone" required />
                <x-input name="whatsapp" label="WhatsApp (if different)" :value="$customer->whatsapp" />
                <x-input name="city" label="City" :value="$customer->city" />
                <x-textarea name="address" label="Address" :value="$customer->address" rows="2" wrapper-class="sm:col-span-2" />
                <x-input name="pincode" label="PIN code" :value="$customer->pincode" />
                <x-input name="birthday" type="date" label="Birthday" :value="$customer->birthday?->toDateString()" />
                <x-input name="anniversary" type="date" label="Anniversary" :value="$customer->anniversary?->toDateString()" />
                <div class="sm:col-span-2"><button class="btn btn-primary">Save changes</button></div>
            </div>
        </form>
        <form method="POST" action="{{ route('customer.profile.password') }}" class="card self-start">
            @csrf @method('PUT')
            <div class="card-header"><h2 class="card-title">Change password</h2></div>
            <div class="card-body space-y-4">
                <x-input name="current_password" type="password" label="Current password" required autocomplete="current-password" />
                <x-input name="password" type="password" label="New password" required autocomplete="new-password" />
                <x-input name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />
                <button class="btn btn-dark">Update password</button>
            </div>
        </form>
    </div>
@endsection
