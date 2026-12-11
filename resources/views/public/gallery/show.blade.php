@extends('layouts.public')
@section('title', $design->title)
@section('description', \Illuminate\Support\Str::limit($design->description, 155))

@section('content')
    <section class="mx-auto max-w-7xl px-6 py-12">
        <nav class="mb-8 flex flex-wrap gap-2 text-xs uppercase tracking-[0.2em] text-ink-400">
            <a href="{{ route('home') }}" class="hover:text-blush-700">Home</a><span>/</span>
            <a href="{{ route('gallery.index') }}" class="hover:text-blush-700">Gallery</a>
            @if($design->category)<span>/</span><a href="{{ route('gallery.category', $design->category) }}" class="hover:text-blush-700">{{ $design->category->name }}</a>@endif
        </nav>

        <div class="grid gap-12 lg:grid-cols-2">
            <div x-data="{ active: 0 }">
                <div class="relative aspect-[3/4] overflow-hidden rounded-3xl bg-beige-100 shadow-soft">
                    @forelse($design->images as $i => $image)
                        <img src="{{ $image->url() }}" alt="{{ $design->title }} photo {{ $i + 1 }}" class="absolute inset-0 h-full w-full object-cover transition duration-500" :class="active === {{ $i }} ? 'opacity-100' : 'opacity-0'">
                    @empty
                        <x-image :src="null" :alt="$design->title" :art="[$design->category?->name, $design->title]" class="h-full w-full" />
                    @endforelse
                </div>
                @if($design->images->count() > 1)
                    <div class="mt-4 grid grid-cols-5 gap-3">
                        @foreach($design->images as $i => $image)
                            <button @click="active = {{ $i }}" class="aspect-square overflow-hidden rounded-xl ring-2 ring-offset-2 ring-offset-cream-100 transition" :class="active === {{ $i }} ? 'ring-blush-500' : 'ring-transparent opacity-70 hover:opacity-100'">
                                <img src="{{ $image->url() }}" alt="" class="h-full w-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                @if($design->category)<p class="eyebrow">{{ $design->category->name }}</p>@endif
                <h1 class="mt-3 font-display text-5xl font-semibold leading-tight text-ink-900">{{ $design->title }}</h1>
                @if($design->design_code)<p class="mt-2 text-sm text-ink-400">Design code: <span class="font-medium text-ink-700">{{ $design->design_code }}</span></p>@endif
                <div class="mt-6 flex flex-wrap gap-6 border-y border-beige-200 py-5">
                    @if($design->price_from)<div><p class="text-xs uppercase tracking-widest text-ink-400">Stitching from</p><p class="font-display text-3xl font-semibold text-blush-700">@money($design->price_from)</p></div>@endif
                    @if($design->estimated_days)<div><p class="text-xs uppercase tracking-widest text-ink-400">Ready in</p><p class="font-display text-3xl font-semibold text-ink-900">{{ $design->estimated_days }} days</p></div>@endif
                </div>
                @if($design->description)<div class="prose-boutique mt-6">{!! nl2br(e($design->description)) !!}</div>@endif

                <div class="mt-8 flex flex-wrap gap-3">
                    @if($settings->whatsappNumber())
                        <a href="{{ \App\Support\WhatsAppLink::shop('Hello! I would like a similar outfit to "'.$design->title.'"'.($design->design_code ? ' ('.$design->design_code.')' : '').'. '.route('gallery.show', $design)) }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-lg"><x-icon name="message-circle" /> Request on WhatsApp</a>
                    @endif
                    <a href="{{ route('appointments.create') }}" class="btn btn-outline btn-lg"><x-icon name="calendar-check" /> Book a Visit</a>
                </div>

                <div class="card mt-10 p-6" id="enquire">
                    <h2 class="font-display text-2xl font-semibold">Request a similar outfit</h2>
                    <p class="mt-1 text-sm text-ink-500">Tell us about your occasion, fabric or changes you'd like. We'll call you back.</p>
                    <form method="POST" action="{{ route('gallery.enquire', $design) }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                        @csrf
                        <x-input name="name" label="Your name" :value="auth()->user()?->name" required />
                        <x-input name="phone" type="tel" label="Mobile" :value="auth()->user()?->phone" required />
                        <x-input name="email" type="email" label="Email (optional)" :value="auth()->user()?->email" wrapper-class="sm:col-span-2" />
                        <x-textarea name="message" label="Your requirements" rows="3" required wrapper-class="sm:col-span-2" placeholder="e.g. I'd like this in maroon silk for my sister's wedding on 12th Feb." />
                        <div class="sm:col-span-2"><button class="btn btn-primary w-full sm:w-auto"><x-icon name="send" /> Send enquiry</button></div>
                    </form>
                </div>
            </div>
        </div>

        @if($related->isNotEmpty())
            <div class="mt-24">
                <h2 class="font-display text-4xl font-semibold">More from {{ $design->category?->name ?? 'our gallery' }}</h2>
                <div class="mt-8 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                    @foreach($related as $item)
                        @include('partials.design-card', ['design' => $item])
                    @endforeach
                </div>
            </div>
        @endif
    </section>
@endsection
