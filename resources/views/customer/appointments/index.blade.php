@extends('layouts.portal')
@section('title', 'My Appointments')

@section('content')
    <x-page-header title="My Appointments"><a href="{{ route('appointments.create') }}" class="btn btn-primary"><x-icon name="calendar-plus" /> Book appointment</a></x-page-header>
    <div class="card">
        @forelse($appointments as $appointment)
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-beige-100 p-5 last:border-0">
                <div class="flex items-center gap-4">
                    <div class="w-14 rounded-xl bg-blush-50 py-2 text-center"><p class="text-[10px] uppercase text-blush-700">{{ $appointment->appointment_date->format('M') }}</p><p class="font-display text-2xl font-semibold leading-none">{{ $appointment->appointment_date->format('d') }}</p></div>
                    <div><p class="font-medium">{{ $appointment->purpose }}</p><p class="text-xs text-ink-400">{{ $appointment->appointment_date->format('l') }} · {{ $appointment->timeLabel() }} · Ref {{ $appointment->reference }}</p>
                        @if($appointment->admin_notes)<p class="mt-1 text-xs text-ink-500">{{ $appointment->admin_notes }}</p>@endif</div>
                </div>
                <div class="flex items-center gap-3">
                    <x-badge :color="$appointment->status->color()">{{ $appointment->status->label() }}</x-badge>
                    @can('cancel', $appointment)
                        <form method="POST" action="{{ route('customer.appointments.cancel', $appointment) }}" data-confirm="Cancel this appointment?" data-confirm-action="Cancel appointment">@csrf @method('PATCH')<button class="btn btn-outline btn-sm">Cancel</button></form>
                    @endcan
                </div>
            </div>
        @empty
            <x-empty-state icon="calendar-days" title="No appointments" message="Book a visit for measurements, trials or design consultation." />
        @endforelse
        @if($appointments->hasPages())<div class="border-t border-beige-100 p-4">{{ $appointments->links() }}</div>@endif
    </div>
@endsection
