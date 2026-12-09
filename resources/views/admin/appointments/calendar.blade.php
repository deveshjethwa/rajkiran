@extends('layouts.admin')
@section('title', 'Appointment Calendar')

@section('content')
    @php
        $start = $month->copy()->startOfWeek(\Illuminate\Support\Carbon::MONDAY);
        $end = $month->copy()->endOfMonth()->endOfWeek(\Illuminate\Support\Carbon::SUNDAY);
    @endphp
    <x-page-header title="Appointment Calendar" :subtitle="$month->format('F Y')">
        <a href="{{ route('admin.appointments.calendar', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" class="btn btn-outline"><x-icon name="chevron-left" /></a>
        <a href="{{ route('admin.appointments.calendar') }}" class="btn btn-outline">Today</a>
        <a href="{{ route('admin.appointments.calendar', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" class="btn btn-outline"><x-icon name="chevron-right" /></a>
        <a href="{{ route('admin.appointments.index') }}" class="btn btn-outline"><x-icon name="list-checks" /> List</a>
    </x-page-header>

    <div class="card overflow-hidden">
        <div class="grid grid-cols-7 border-b border-beige-100 bg-cream-100 text-center text-[11px] font-semibold uppercase tracking-widest text-ink-500">
            @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d)<div class="py-3">{{ $d }}</div>@endforeach
        </div>
        <div class="grid grid-cols-7">
            @for($day = $start->copy(); $day->lte($end); $day->addDay())
                @php $items = $appointments->get($day->toDateString(), collect()); @endphp
                <div class="min-h-28 border-b border-r border-beige-100 p-1.5 sm:p-2 {{ $day->month !== $month->month ? 'bg-cream-50 text-ink-300' : '' }} {{ $day->isToday() ? 'bg-blush-50/60' : '' }}">
                    <a href="{{ route('admin.appointments.index', ['date' => $day->toDateString(), 'view' => 'all']) }}" class="mb-1 inline-flex h-6 w-6 items-center justify-center rounded-full text-xs {{ $day->isToday() ? 'bg-blush-700 text-white' : 'hover:bg-beige-100' }}">{{ $day->day }}</a>
                    <div class="space-y-1">
                        @foreach($items->take(3) as $a)
                            <a href="{{ route('admin.appointments.show', $a) }}" class="block truncate rounded-md px-1.5 py-0.5 text-[11px] {{ $a->status === \App\Enums\AppointmentStatus::Confirmed ? 'bg-emerald-100 text-emerald-800' : ($a->status === \App\Enums\AppointmentStatus::Pending ? 'bg-amber-100 text-amber-800' : 'bg-sky-100 text-sky-800') }}">
                                {{ $a->timeLabel() }} {{ $a->name }}
                            </a>
                        @endforeach
                        @if($items->count() > 3)<a href="{{ route('admin.appointments.index', ['date' => $day->toDateString(), 'view' => 'all']) }}" class="block px-1.5 text-[11px] text-blush-700">+{{ $items->count() - 3 }} more</a>@endif
                    </div>
                </div>
            @endfor
        </div>
    </div>
    <div class="mt-3 flex gap-4 text-xs text-ink-500">
        <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-emerald-100"></span> Confirmed</span>
        <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-amber-100"></span> Pending</span>
        <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-sky-100"></span> Completed</span>
    </div>
@endsection
