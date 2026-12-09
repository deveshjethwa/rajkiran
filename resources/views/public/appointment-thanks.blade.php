@extends('layouts.public')
@section('title', 'Appointment requested')

@section('content')
    <section class="mx-auto max-w-2xl px-6 py-24 text-center">
        <span class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-emerald-100 text-emerald-600"><x-icon name="circle-check" class="h-10 w-10" /></span>
        <h1 class="mt-6 font-display text-5xl font-semibold">Thank you, {{ $appointment->name }}!</h1>
        <p class="mt-4 text-ink-500">Your appointment request has been received. We will confirm it shortly.</p>
        <div class="card mx-auto mt-10 max-w-md p-6 text-left">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between"><dt class="text-ink-400">Reference</dt><dd class="font-medium">{{ $appointment->reference }}</dd></div>
                <div class="flex justify-between"><dt class="text-ink-400">Purpose</dt><dd class="font-medium">{{ $appointment->purpose }}</dd></div>
                <div class="flex justify-between"><dt class="text-ink-400">Date</dt><dd class="font-medium">{{ $appointment->appointment_date->format('l, d M Y') }}</dd></div>
                <div class="flex justify-between"><dt class="text-ink-400">Time</dt><dd class="font-medium">{{ $appointment->timeLabel() }}</dd></div>
                <div class="flex justify-between"><dt class="text-ink-400">Status</dt><dd><x-badge :color="$appointment->status->color()">{{ $appointment->status->label() }}</x-badge></dd></div>
            </dl>
        </div>
        <div class="mt-10 flex flex-wrap justify-center gap-3">
            <a href="{{ route('home') }}" class="btn btn-outline">Back to home</a>
            @auth<a href="{{ route('customer.appointments.index') }}" class="btn btn-primary">My appointments</a>@endauth
            @if($settings->whatsappNumber())<a href="{{ \App\Support\WhatsAppLink::shop('Hello, I just booked appointment '.$appointment->reference.'.') }}" target="_blank" rel="noopener" class="btn btn-whatsapp"><x-icon name="message-circle" /> WhatsApp us</a>@endif
        </div>
    </section>
@endsection
