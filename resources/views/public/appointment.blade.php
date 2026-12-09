@extends('layouts.public')
@section('title', 'Book an Appointment')
@section('description', 'Book a measurement, design consultation, trial or bridal appointment online.')

@section('content')
    @include('partials.page-hero', ['eyebrow' => 'Reserve your visit', 'title' => 'Book an <em class="text-blush-700">Appointment</em>', 'crumb' => 'Appointment', 'subtitle' => 'Choose a convenient time. We will confirm your appointment on WhatsApp or by phone.'])

    <section class="mx-auto max-w-5xl px-6 py-16">
        @if(! $enabled)
            <div class="card"><x-empty-state icon="calendar-days" title="Online booking is paused" message="Please call or WhatsApp us to book your appointment.">
                @if($settings->get('shop_phone'))<a href="tel:{{ $settings->get('shop_phone') }}" class="btn btn-primary"><x-icon name="phone" /> Call us</a>@endif
                @if($settings->whatsappNumber())<a href="{{ \App\Support\WhatsAppLink::shop('Hello, I would like to book an appointment.') }}" class="btn btn-whatsapp" target="_blank" rel="noopener"><x-icon name="message-circle" /> WhatsApp</a>@endif
            </x-empty-state></div>
        @else
            <form method="POST" action="{{ route('appointments.store') }}" class="card grid gap-0 overflow-hidden lg:grid-cols-2">
                @csrf
                <div class="space-y-5 p-7 sm:p-9">
                    <h2 class="font-display text-3xl font-semibold">Your details</h2>
                    <x-input name="name" label="Full name" :value="$customer?->name ?? auth()->user()?->name" required />
                    <x-input name="phone" type="tel" label="Mobile / WhatsApp number" :value="$customer?->whatsappNumber() ?? auth()->user()?->phone" required />
                    <x-input name="email" type="email" label="Email (optional)" :value="$customer?->email ?? auth()->user()?->email" />
                    <x-select name="purpose" label="Purpose of visit" :options="array_combine($purposes, $purposes)" placeholder="Select purpose" required />
                    <x-textarea name="notes" label="Anything we should know?" rows="3" placeholder="Occasion, outfit type, reference designs…" />
                </div>
                <div class="space-y-5 bg-cream-50 p-7 sm:p-9">
                    <h2 class="font-display text-3xl font-semibold">Date &amp; time</h2>
                    @include('partials.slot-picker', ['max' => $maxDate])
                    <button type="submit" class="btn btn-primary btn-lg w-full"><x-icon name="calendar-check" /> Request appointment</button>
                    <p class="text-center text-xs text-ink-400">Your appointment is confirmed once our team approves it.</p>
                </div>
            </form>
        @endif
    </section>
@endsection
