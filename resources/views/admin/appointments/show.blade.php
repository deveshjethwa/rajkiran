@extends('layouts.admin')
@section('title', 'Appointment '.$appointment->reference)

@section('content')
    <x-page-header :title="$appointment->purpose" :subtitle="$appointment->reference.' · '.$appointment->appointment_date->format('l, d M Y').' at '.$appointment->timeLabel()" :back="route('admin.appointments.index')">
        <x-badge :color="$appointment->status->color()" class="!text-xs">{{ $appointment->status->label() }}</x-badge>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="card p-6">
                <dl class="grid gap-5 sm:grid-cols-2">
                    <div><dt class="label">Name</dt><dd class="font-medium">{{ $appointment->name }}</dd></div>
                    <div><dt class="label">Phone</dt><dd><a href="tel:{{ $appointment->phone }}">{{ $appointment->phone }}</a></dd></div>
                    <div><dt class="label">Email</dt><dd>{{ $appointment->email ?: '—' }}</dd></div>
                    <div><dt class="label">Customer profile</dt><dd>@if($appointment->customer)<a href="{{ route('admin.customers.show', $appointment->customer) }}" class="text-blush-700 hover:underline">{{ $appointment->customer->name }} ({{ $appointment->customer->customer_code }})</a>@else<span class="text-ink-400">Guest booking</span>@endif</dd></div>
                    <div class="sm:col-span-2"><dt class="label">Customer notes</dt><dd>{{ $appointment->notes ?: '—' }}</dd></div>
                    <div><dt class="label">Requested</dt><dd>{{ $appointment->created_at->format('d M Y, g:i A') }}</dd></div>
                    <div><dt class="label">Handled by</dt><dd>{{ $appointment->handler?->name ?? '—' }}</dd></div>
                </dl>
                <div class="mt-6 flex flex-wrap gap-2">
                    <a href="{{ \App\Support\WhatsAppLink::make($appointment->phone, 'Hello '.$appointment->name.', regarding your appointment on '.$appointment->appointment_date->format('d M').' at '.$appointment->timeLabel().': ') }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-sm"><x-icon name="message-circle" /> WhatsApp</a>
                    @if($appointment->customer)<a href="{{ route('admin.measurements.create', $appointment->customer) }}" class="btn btn-outline btn-sm"><x-icon name="ruler" /> Take measurements</a><a href="{{ route('admin.orders.create', ['customer' => $appointment->customer_id]) }}" class="btn btn-outline btn-sm"><x-icon name="plus" /> Create order</a>@endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Admin notes</h2></div>
                <form method="POST" action="{{ route('admin.appointments.update', $appointment) }}" class="card-body space-y-3">
                    @csrf @method('PUT')
                    <x-textarea name="admin_notes" :value="$appointment->admin_notes" rows="3" />
                    <button class="btn btn-outline btn-sm">Save notes</button>
                </form>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Change status</h2></div>
                <div class="card-body grid grid-cols-2 gap-2">
                    @foreach(['confirmed' => ['Approve', 'bg-emerald-600 text-white hover:bg-emerald-700'], 'completed' => ['Completed', 'btn-outline'], 'rejected' => ['Reject', 'btn-outline'], 'cancelled' => ['Cancel', 'btn-outline']] as $value => [$label, $class])
                        @if($appointment->status->value !== $value)
                            <form method="POST" action="{{ route('admin.appointments.status', $appointment) }}" data-ajax @if(in_array($value, ['rejected', 'cancelled'])) data-confirm="Mark this appointment as {{ $value }}?" @endif>@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $value }}"><button class="btn btn-sm w-full {{ $class }}">{{ $label }}</button></form>
                        @endif
                    @endforeach
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h2 class="card-title">Reschedule</h2></div>
                <form method="POST" action="{{ route('admin.appointments.reschedule', $appointment) }}" data-ajax class="card-body space-y-4">
                    @csrf @method('PATCH')
                    @include('partials.slot-picker', ['date' => $appointment->appointment_date->isPast() && ! $appointment->appointment_date->isToday() ? '' : $appointment->appointment_date->toDateString()])
                    <button class="btn btn-primary w-full"><x-icon name="calendar-check" /> Reschedule &amp; confirm</button>
                </form>
            </div>
        </div>
    </div>
@endsection
