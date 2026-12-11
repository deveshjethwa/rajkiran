@extends('layouts.public')
@section('title', $service->name)
@section('description', $service->short_description)

@section('content')
    @include('partials.page-hero', ['eyebrow' => $service->category?->name ?? 'Service', 'title' => e($service->name), 'crumb' => 'Services', 'subtitle' => $service->short_description])

    <section class="mx-auto max-w-7xl px-6 py-16">
        <div class="grid gap-12 lg:grid-cols-5">
            <div class="lg:col-span-3">
                <x-image :src="$service->image ? Storage::disk('public')->url($service->image) : null" :alt="$service->name" :art="$service->name" class="aspect-[16/10] w-full rounded-3xl object-cover object-[50%_22%] shadow-soft" />
                <div class="prose-boutique mt-10">{!! nl2br(e($service->description)) !!}</div>
            </div>
            <aside class="lg:col-span-2">
                <div class="card sticky top-28 p-7">
                    <p class="eyebrow">Pricing</p>
                    <p class="mt-2 font-display text-4xl font-semibold text-blush-700">{{ $service->price_label ?: 'From' }} @money($service->base_price)</p>
                    <ul class="mt-6 space-y-3 text-sm text-ink-600">
                        @if($service->estimated_days)<li class="flex items-center gap-3"><x-icon name="clock" class="text-gold-500" /> Ready in about {{ $service->estimated_days }} days</li>@endif
                        <li class="flex items-center gap-3"><x-icon name="ruler" class="text-gold-500" /> Made to your measurements</li>
                        <li class="flex items-center gap-3"><x-icon name="sparkles" class="text-gold-500" /> Trial fitting included</li>
                    </ul>
                    <p class="mt-5 text-xs text-ink-400">Final price depends on design, fabric and detailing. We'll confirm before stitching.</p>
                    <div class="mt-6 space-y-2">
                        <a href="{{ route('appointments.create') }}" class="btn btn-primary w-full"><x-icon name="calendar-check" /> Book Appointment</a>
                        @if($settings->whatsappNumber())
                            <a href="{{ \App\Support\WhatsAppLink::shop('Hello! I am interested in '.$service->name.'.') }}" target="_blank" rel="noopener" class="btn btn-whatsapp w-full"><x-icon name="message-circle" /> Enquire on WhatsApp</a>
                        @endif
                    </div>
                </div>
            </aside>
        </div>

        @if($designs->isNotEmpty())
            <div class="mt-20">
                <h2 class="font-display text-4xl font-semibold">Designs you may love</h2>
                <div class="mt-8 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                    @foreach($designs as $design)
                        @include('partials.design-card', ['design' => $design])
                    @endforeach
                </div>
            </div>
        @endif
    </section>
@endsection
