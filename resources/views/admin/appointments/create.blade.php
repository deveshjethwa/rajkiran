@extends('layouts.admin')
@section('title', 'New Appointment')

@section('content')
    <x-page-header title="New Appointment" subtitle="Book on behalf of a customer (walk-in or phone call)." :back="route('admin.appointments.index')" />
    <form method="POST" action="{{ route('admin.appointments.store') }}" class="grid gap-6 lg:grid-cols-2">
        @csrf
        <input type="hidden" name="customer_id" value="{{ $customer?->id }}">
        <div class="card"><div class="card-body space-y-4">
            <x-input name="name" label="Name" :value="$customer?->name" required />
            <x-input name="phone" label="Phone" :value="$customer?->whatsappNumber()" required />
            <x-input name="email" type="email" label="Email" :value="$customer?->email" />
            <x-select name="purpose" label="Purpose" :options="array_combine($purposes, $purposes)" required />
            <x-textarea name="notes" label="Notes" rows="3" />
        </div></div>
        <div class="card"><div class="card-body space-y-4">
            @include('partials.slot-picker')
            <x-checkbox name="confirm" label="Confirm immediately" help="Sends the confirmation message to the customer." :checked="true" />
            <button class="btn btn-primary btn-lg w-full"><x-icon name="calendar-check" /> Save appointment</button>
        </div></div>
    </form>
@endsection
