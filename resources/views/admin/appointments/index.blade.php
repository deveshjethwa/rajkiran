@extends('layouts.admin')
@section('title', 'Appointments')

@section('content')
    <x-page-header title="Appointments" :subtitle="$pendingCount ? $pendingCount.' request(s) awaiting approval' : 'Manage bookings, approvals and reschedules.'">
        <a href="{{ route('admin.appointments.calendar') }}" class="btn btn-outline"><x-icon name="calendar-days" /> Calendar</a>
        <a href="{{ route('admin.appointments.create') }}" class="btn btn-primary"><x-icon name="calendar-plus" /> New Appointment</a>
    </x-page-header>

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach(['upcoming' => 'Upcoming', 'past' => 'Past', 'all' => 'All'] as $key => $label)
            <a href="{{ request()->fullUrlWithQuery(['view' => $key, 'page' => null]) }}" @class(['btn btn-sm', 'btn-primary' => request('view', 'upcoming') === $key, 'btn-outline' => request('view', 'upcoming') !== $key])>{{ $label }}</a>
        @endforeach
        <a href="{{ route('admin.appointments.index', ['status' => 'pending', 'view' => 'all']) }}" @class(['btn btn-sm', 'btn-primary' => request('status') === 'pending', 'btn-outline' => request('status') !== 'pending'])>Pending approval ({{ $pendingCount }})</a>
    </div>

    <div class="card">
        <div class="border-b border-beige-100 p-4">
            <x-search-bar placeholder="Name, phone or reference…">
                <input type="hidden" name="view" value="{{ request('view', 'upcoming') }}">
                <select name="status" class="input w-auto"><option value="">All statuses</option>@foreach($statuses as $v => $l)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>@endforeach</select>
                <input type="date" name="date" value="{{ request('date') }}" class="input w-auto">
            </x-search-bar>
        </div>
        @if($appointments->isNotEmpty())
            <div class="table-wrap"><table class="table">
                <thead><tr><th>When</th><th>Customer</th><th>Purpose</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                    @foreach($appointments as $appointment)
                        <tr>
                            <td><p class="font-medium">{{ $appointment->appointment_date->isToday() ? 'Today' : $appointment->appointment_date->format('D, d M Y') }}</p><p class="text-xs text-ink-400">{{ $appointment->timeLabel() }} · {{ $appointment->reference }}</p></td>
                            <td><p>{{ $appointment->name }}</p><p class="text-xs text-ink-400">{{ $appointment->phone }}</p></td>
                            <td>{{ $appointment->purpose }}</td>
                            <td><x-badge :color="$appointment->status->color()">{{ $appointment->status->label() }}</x-badge></td>
                            <td class="text-right whitespace-nowrap">
                                @if($appointment->status === \App\Enums\AppointmentStatus::Pending)
                                    <form method="POST" action="{{ route('admin.appointments.status', $appointment) }}" data-ajax class="inline">@csrf @method('PATCH')<input type="hidden" name="status" value="confirmed"><button class="btn btn-sm bg-emerald-600 text-white hover:bg-emerald-700"><x-icon name="check" /> Approve</button></form>
                                    <form method="POST" action="{{ route('admin.appointments.status', $appointment) }}" data-ajax data-confirm="Reject this appointment request?" data-confirm-action="Reject" class="inline">@csrf @method('PATCH')<input type="hidden" name="status" value="rejected"><button class="btn btn-sm btn-outline">Reject</button></form>
                                @endif
                                <a href="{{ route('admin.appointments.show', $appointment) }}" class="btn-icon"><x-icon name="eye" /></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="border-t border-beige-100 p-4">{{ $appointments->links() }}</div>
        @else
            <x-empty-state icon="calendar-days" title="No appointments found" />
        @endif
    </div>
@endsection
