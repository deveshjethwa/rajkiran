@extends('layouts.public')
@section('title', 'Contact Us')
@section('description', 'Get in touch with '.$settings->shopName().' — call, WhatsApp, email or visit our boutique.')

@section('content')
    @include('partials.page-hero', ['eyebrow' => 'Get in touch', 'title' => 'Contact <em class="text-blush-700">Us</em>', 'crumb' => 'Contact', 'subtitle' => 'Questions about a design, pricing or delivery? We are happy to help.'])

    <section class="mx-auto max-w-7xl px-6 py-16">
        <div class="grid gap-10 lg:grid-cols-5">
            <div class="space-y-4 lg:col-span-2">
                @foreach([
                    ['phone', 'Call us', $settings->get('shop_phone'), $settings->get('shop_phone') ? 'tel:'.$settings->get('shop_phone') : null],
                    ['message-circle', 'WhatsApp', $settings->whatsappNumber(), $settings->whatsappNumber() ? \App\Support\WhatsAppLink::shop('Hello!') : null],
                    ['mail', 'Email', $settings->get('shop_email'), $settings->get('shop_email') ? 'mailto:'.$settings->get('shop_email') : null],
                    ['map-pin', 'Visit', $settings->fullAddress() ?: ($settings->get('shop_map_directions') ? 'Open in Google Maps' : null), $settings->get('shop_map_directions') ?: null],
                ] as [$icon, $label, $value, $href])
                    @if($value)
                        <div class="card flex items-start gap-4 p-5">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-blush-50 text-blush-700"><x-icon :name="$icon" class="h-5 w-5" /></span>
                            <div><p class="text-xs uppercase tracking-widest text-ink-400">{{ $label }}</p>
                                @if($href)<a href="{{ $href }}" @if(str_starts_with($href, 'http')) target="_blank" rel="noopener" @endif class="mt-1 block font-medium text-ink-900 hover:text-blush-700">{{ $value }}</a>@else<p class="mt-1 font-medium text-ink-900">{{ $value }}</p>@endif
                            </div>
                        </div>
                    @endif
                @endforeach
                @if($hours = (array) $settings->get('opening_hours'))
                    <div class="card p-5">
                        <p class="flex items-center gap-2 text-xs uppercase tracking-widest text-ink-400"><x-icon name="clock" /> Opening hours</p>
                        <dl class="mt-3 space-y-2 text-sm">
                            @foreach($hours as $row)<div class="flex justify-between gap-4"><dt class="text-ink-500">{{ $row['day'] ?? '' }}</dt><dd class="font-medium">{{ $row['hours'] ?? '' }}</dd></div>@endforeach
                        </dl>
                    </div>
                @endif
            </div>

            <div class="card p-7 sm:p-10 lg:col-span-3">
                <h2 class="font-display text-3xl font-semibold">Send us a message</h2>
                <form method="POST" action="{{ route('contact.store') }}" class="mt-6 grid gap-5 sm:grid-cols-2">
                    @csrf
                    <x-input name="name" label="Your name" :value="auth()->user()?->name" required />
                    <x-input name="phone" type="tel" label="Mobile number" :value="auth()->user()?->phone" required />
                    <x-input name="email" type="email" label="Email" :value="auth()->user()?->email" />
                    <x-select name="service_id" label="Interested in" :options="$services->pluck('name', 'id')" placeholder="General enquiry" />
                    <x-input name="subject" label="Subject" wrapper-class="sm:col-span-2" />
                    <x-textarea name="message" label="Message" rows="5" required wrapper-class="sm:col-span-2" />
                    <div class="sm:col-span-2"><button class="btn btn-primary btn-lg"><x-icon name="send" /> Send message</button></div>
                </form>
            </div>
        </div>

        @if($settings->get('shop_map_embed'))
            <div class="relative mt-14 overflow-hidden rounded-[2rem] shadow-soft" data-reveal="zoom">
                <iframe src="{{ $settings->get('shop_map_embed') }}" class="h-[28rem] w-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Map to {{ $settings->shopName() }}"></iframe>
                <div class="card absolute bottom-5 left-5 right-5 flex flex-wrap items-center justify-between gap-4 p-5 sm:right-auto sm:max-w-md">
                    <div class="flex items-start gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-blush-700 text-gold-200"><x-icon name="map-pin" class="h-5 w-5" /></span>
                        <div><p class="font-display text-xl font-semibold">{{ $settings->shopName() }}</p>@if($settings->fullAddress())<p class="text-sm text-ink-500">{{ $settings->fullAddress() }}</p>@endif</div>
                    </div>
                    @if($settings->get('shop_map_directions'))<a href="{{ $settings->get('shop_map_directions') }}" target="_blank" rel="noopener" class="btn btn-primary" data-magnetic><x-icon name="send" /> Get directions</a>@endif
                </div>
            </div>
        @endif
    </section>
@endsection
