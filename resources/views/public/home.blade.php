@extends('layouts.public')

@section('content')
    @php
        $heroDesigns = $featuredDesigns->merge($latestDesigns)->unique('id')->values();
        $stats = collect((array) $settings->get('home_stats'))->filter(fn ($stat) => filled($stat['value'] ?? null))->values()->all();
    @endphp

    {{-- HERO: live WebGL ivory silk with banner content layered on top --}}
    <section data-motion-zone class="hero-light grain relative isolate flex min-h-[100svh] items-center overflow-hidden pt-[72px] text-ink-900"
             x-data="{ active: 0, total: {{ max(1, $banners->count()) }} }"
             x-init="if (total > 1) setInterval(() => active = (active + 1) % total, 7000)">
        <canvas data-silk="light" class="absolute inset-0 -z-10 h-full w-full" aria-hidden="true"></canvas>
        <div class="absolute inset-0 -z-10 bg-gradient-to-b from-cream-50/80 via-cream-50/45 to-cream-50/10 lg:bg-gradient-to-r lg:from-cream-50/90 lg:via-cream-50/40 lg:to-transparent"></div>

        <div class="mx-auto grid w-full max-w-7xl items-center gap-x-12 gap-y-8 px-5 pb-12 pt-8 sm:px-6 sm:py-16 lg:grid-cols-[1.15fr_0.85fr]">
            <div class="text-center lg:text-left">
                @if($banners->isNotEmpty())
                    @foreach($banners as $i => $banner)
                        <div x-show="active === {{ $i }}" @if($i > 0) x-cloak @endif x-transition:enter="transition duration-700" x-transition:enter-start="opacity-0 translate-y-4">
                            @if($banner->eyebrow)<p class="eyebrow text-gold-600">{{ $banner->eyebrow }}</p>@endif
                            <h1 class="mt-4 font-display text-[2.6rem] font-semibold leading-[1.04] sm:mt-5 sm:text-7xl xl:text-8xl">
                                <span class="line-mask"><span>{{ $banner->title }}</span></span>
                            </h1>
                            @if($banner->subtitle)<p class="mx-auto mt-5 max-w-xl text-base text-ink-700 sm:mt-7 sm:text-lg lg:mx-0">{{ $banner->subtitle }}</p>@endif
                            <div class="mt-7 grid grid-cols-2 gap-3 sm:mt-10 sm:flex sm:flex-wrap sm:justify-center lg:justify-start">
                                @if($banner->button_text && $banner->button_link)
                                    <a href="{{ $banner->button_link }}" class="btn btn-primary btn-lg px-4 sm:px-7" data-magnetic>{{ $banner->button_text }} <x-icon name="arrow-right" /></a>
                                @endif
                                <a href="{{ route('appointments.create') }}" class="btn btn-lg border border-ink-900/15 bg-white/60 px-4 text-ink-900 backdrop-blur hover:bg-white sm:px-7" data-magnetic><x-icon name="calendar-check" /> Book a Fitting</a>
                            </div>
                        </div>
                    @endforeach
                @else
                    <p class="eyebrow text-gold-600">{{ $settings->get('shop_tagline') }}</p>
                    <h1 class="mt-4 font-display text-[2.6rem] font-semibold leading-[1.04] sm:mt-6 sm:text-7xl xl:text-8xl">
                        <span class="line-mask" style="--i:0"><span>Tailored to</span></span>
                        <span class="line-mask" style="--i:1"><span><em class="text-blush-700">your</em> grace,</span></span>
                        <span class="line-mask" style="--i:2"><span class="text-outline-wine">stitched with love.</span></span>
                    </h1>
                    <p class="mx-auto mt-5 max-w-xl text-base text-ink-700 sm:mt-8 sm:text-lg lg:mx-0">Designer blouses, lehengas, gowns, kurtis and bridal couture, made to your exact measurements by expert hands.</p>
                    <div class="mt-7 grid grid-cols-2 gap-3 sm:mt-10 sm:flex sm:flex-wrap sm:justify-center lg:justify-start">
                        <a href="{{ route('appointments.create') }}" class="btn btn-primary btn-lg px-4 sm:px-7" data-magnetic><x-icon name="calendar-check" /> <span class="sm:hidden">Book now</span><span class="hidden sm:inline">Book an Appointment</span></a>
                        <a href="{{ route('gallery.index') }}" class="btn btn-lg border border-ink-900/15 bg-white/60 px-4 text-ink-900 backdrop-blur hover:bg-white sm:px-7" data-magnetic><span class="sm:hidden">Designs</span><span class="hidden sm:inline">Explore Designs</span> <x-icon name="arrow-right" /></a>
                    </div>
                @endif
            </div>

            {{-- 3D tailoring still life: banner photo or featured design in the arch, else the bridal illustration --}}
            @php
                $heroImage = $banners->first()?->image ? Storage::disk('public')->url($banners->first()->image) : $heroDesigns->first()?->coverImage?->url();
            @endphp
            <div class="lg:row-span-2">@include('partials.tailor.scene', ['image' => $heroImage, 'art' => 'bridal'])</div>

            @if($stats)
                <dl class="grid grid-cols-3 gap-3 border-t border-ink-900/10 pt-6 text-center sm:flex sm:flex-wrap sm:justify-center sm:gap-x-12 sm:gap-y-6 sm:pt-8 lg:col-start-1 lg:justify-start lg:text-left">
                    @foreach($stats as $stat)
                        <div class="flex flex-col-reverse">
                            <dt class="mt-1 text-[10px] uppercase leading-snug tracking-[0.16em] text-ink-500 sm:text-[11px] sm:tracking-[0.22em]">{{ $stat['label'] ?? '' }}</dt>
                            <dd class="font-display text-3xl font-semibold text-blush-700 sm:text-5xl" data-count>{{ $stat['value'] ?? '' }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>

        @if($banners->count() > 1)
            <div class="absolute bottom-6 left-1/2 flex -translate-x-1/2 gap-2">
                @foreach($banners as $i => $banner)
                    <button class="h-1 rounded-full transition-all duration-500" :class="active === {{ $i }} ? 'w-12 bg-blush-700' : 'w-5 bg-ink-900/20'" @click="active = {{ $i }}" aria-label="Show slide {{ $i + 1 }}"></button>
                @endforeach
            </div>
        @endif
        <a href="#intro" class="absolute bottom-8 right-8 hidden items-center gap-3 text-[11px] uppercase tracking-[0.3em] text-ink-500 hover:text-blush-700 md:flex">Scroll <span class="block h-10 w-px animate-pulse bg-gradient-to-b from-blush-600 to-transparent"></span></a>
    </section>

    {{-- MARQUEE of services --}}
    @if($services->isNotEmpty() || $categories->isNotEmpty())
        @php $words = $services->pluck('name')->merge($categories->pluck('name'))->unique()->values(); @endphp
        <div data-motion-zone class="overflow-hidden border-y border-gold-300/30 bg-blush-800 py-4 text-cream-100 sm:py-5" aria-hidden="true">
            <div class="marquee">
                @foreach([1, 2] as $copy)
                    @foreach($words as $word)
                        <span class="flex items-center gap-6 px-3 font-display text-xl italic sm:gap-8 sm:px-4 sm:text-3xl">{{ $word }} <x-icon name="sparkles" class="h-4 w-4 text-gold-300" /></span>
                    @endforeach
                @endforeach
            </div>
        </div>
    @endif

    {{-- INTRO --}}
    <section id="intro" class="mx-auto max-w-7xl px-5 py-16 sm:px-6 sm:py-28">
        <div class="grid items-center gap-16 lg:grid-cols-2">
            <div class="relative" data-reveal="left">
                <div class="absolute -left-5 -top-5 h-full w-full rounded-[2rem] border border-gold-300" data-parallax="0.06"></div>
                <div class="relative overflow-hidden rounded-[2rem] shadow-soft" data-tilt="6">
                    <x-image :src="$settings->imageUrl('home_intro_image')" alt="Our atelier" art="atelier" class="aspect-[4/3] w-full object-[50%_35%]" />
                    <span class="tilt-glare"></span>
                </div>
            </div>
            <div data-reveal="right">
                <p class="eyebrow">Welcome to {{ $settings->shopName() }}</p>
                <h2 class="section-title mt-4">{{ $settings->get('home_intro_title') }}</h2>
                <p class="mt-6 text-lg leading-relaxed text-ink-500">{{ $settings->get('home_intro_text') }}</p>
                <div class="mt-9 flex flex-wrap gap-3">
                    <a href="{{ route('about') }}" class="btn btn-dark" data-magnetic>Our Story <x-icon name="arrow-right" /></a>
                    @if($settings->whatsappNumber())
                        <a href="{{ \App\Support\WhatsAppLink::shop('Hello! I would like to enquire about stitching.') }}" target="_blank" rel="noopener" class="btn btn-whatsapp" data-magnetic><x-icon name="message-circle" /> Chat on WhatsApp</a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    @include('partials.tailor.cut-line', ['label' => 'Cut to your measure'])

    {{-- SERVICES: 3D tilt cards --}}
    @if($services->isNotEmpty())
        <section class="relative overflow-hidden bg-cream-50 py-16 sm:py-28">
            <div class="paisley-bg absolute inset-0 opacity-60"></div>
            <div class="relative mx-auto max-w-7xl px-6">
                <div data-reveal>@include('partials.section-heading', ['eyebrow' => 'What we craft', 'title' => 'Our Signature <em class="text-blush-700">Services</em>', 'text' => 'From everyday kurtis to heirloom bridal lehengas, every garment is cut and stitched to your measurements.'])</div>
                <div class="swipe-row mt-10 sm:mt-16 sm:grid sm:grid-cols-2 sm:gap-7 lg:grid-cols-3">
                    @foreach($services as $service)
                        <a href="{{ route('services.show', $service) }}" class="card group relative w-[82%] shrink-0 snap-center overflow-hidden p-6 sm:w-auto sm:p-8" data-tilt="10" data-reveal style="--i: {{ $loop->index % 3 }}">
                            <div class="absolute -right-12 -top-12 h-40 w-40 rounded-full bg-gradient-to-br from-blush-100 to-gold-100 opacity-70 transition duration-700 group-hover:scale-150"></div>
                            <span class="tilt-pop relative flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-blush-700 to-blush-800 text-gold-200 shadow-soft"><x-icon :name="$service->icon ?: 'scissors'" class="h-7 w-7" /></span>
                            <h3 class="tilt-pop relative mt-7 font-display text-3xl font-semibold text-ink-900">{{ $service->name }}</h3>
                            <p class="relative mt-3 text-sm leading-relaxed text-ink-500">{{ $service->short_description }}</p>
                            <div class="relative mt-7 flex items-center justify-between border-t border-beige-100 pt-5 text-sm">
                                <span class="font-medium text-blush-700">{{ $service->price_label ?: 'From' }} @money($service->base_price)</span>
                                <span class="flex h-9 w-9 items-center justify-center rounded-full border border-beige-200 transition group-hover:border-blush-700 group-hover:bg-blush-700 group-hover:text-white"><x-icon name="arrow-up-right" /></span>
                            </div>
                            <span class="tilt-glare"></span>
                        </a>
                    @endforeach
                </div>
                <div class="mt-14 text-center" data-reveal><a href="{{ route('services.index') }}" class="btn btn-outline" data-magnetic>View all services <x-icon name="arrow-right" /></a></div>
            </div>
        </section>
    @endif

    {{-- FABRICS: swatch book fanning open in 3D --}}
    @include('partials.tailor.swatches')

    {{-- COLLECTIONS: CSS 3D ring --}}
    @if($categories->isNotEmpty())
        <section class="relative overflow-hidden bg-ink-900 py-16 sm:py-28 text-cream-100">
            <div class="paisley-bg absolute inset-0 opacity-25"></div>
            <div class="relative mx-auto max-w-7xl px-6">
                <div class="mx-auto max-w-2xl text-center" data-reveal>
                    <p class="eyebrow text-gold-300">Featured collections</p>
                    <h2 class="mt-4 font-display text-4xl font-semibold sm:text-6xl">Step into the <em class="text-gold-200">atelier</em></h2>
                    <div class="gold-rule"></div>
                    <p class="mt-5 text-cream-200/70">Drag to turn the collection. Tap a piece to explore.</p>
                </div>
                <div class="ring-stage mt-10 sm:mt-16" data-carousel3d>
                    <div class="ring-3d" data-ring>
                        @foreach($categories->take(10) as $category)
                            <a href="{{ route('gallery.category', $category) }}" class="group block overflow-hidden rounded-[1.75rem] bg-ink-800 shadow-2xl ring-1 ring-gold-300/20" draggable="false">
                                <div class="relative aspect-[3/4]">
                                    <x-image :src="$category->image ? Storage::disk('public')->url($category->image) : null" :alt="$category->name" :art="$category->name" class="pointer-events-none h-full w-full" />
                                    <div class="absolute inset-0 bg-gradient-to-t from-ink-900/90 via-ink-900/10 to-transparent"></div>
                                    <div class="absolute inset-x-0 bottom-0 p-5">
                                        <h3 class="font-display text-2xl font-semibold text-cream-50">{{ $category->name }}</h3>
                                        <p class="mt-1 flex items-center gap-1 text-[11px] uppercase tracking-[0.22em] text-gold-200">{{ $category->designs_count ? $category->designs_count.' designs' : 'Explore' }} <x-icon name="arrow-right" class="h-3 w-3 transition group-hover:translate-x-1" /></p>
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                    @if($categories->count() >= 3)
                        <div class="mt-10 flex justify-center gap-3">
                            <button type="button" data-ring-prev class="flex h-12 w-12 items-center justify-center rounded-full border border-cream-100/25 transition hover:border-gold-300 hover:text-gold-200" aria-label="Previous collection"><x-icon name="arrow-left" /></button>
                            <button type="button" data-ring-next class="flex h-12 w-12 items-center justify-center rounded-full border border-cream-100/25 transition hover:border-gold-300 hover:text-gold-200" aria-label="Next collection"><x-icon name="arrow-right" /></button>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- LATEST DESIGNS --}}
    <section class="bg-gradient-to-b from-blush-50 to-cream-100 py-16 sm:py-28">
        <div class="mx-auto max-w-7xl px-6">
            <div class="flex flex-wrap items-end justify-between gap-6" data-reveal>
                <div>
                    <p class="eyebrow">Fresh from our atelier</p>
                    <h2 class="section-title mt-4">Latest <em class="text-blush-700">Fashion Designs</em></h2>
                </div>
                <a href="{{ route('gallery.index') }}" class="btn btn-outline" data-magnetic>Open design gallery <x-icon name="arrow-right" /></a>
            </div>
            @if($latestDesigns->isNotEmpty())
                <div class="mt-10 sm:mt-14 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                    @foreach($latestDesigns as $design)
                        <div data-reveal style="--i: {{ $loop->index % 4 }}">@include('partials.design-card', ['design' => $design])</div>
                    @endforeach
                </div>
            @elseif($categories->isNotEmpty())
                {{-- No designs yet: show the styles we stitch, illustrated --}}
                <div class="mt-10 sm:mt-14 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                    @foreach($categories->take(8) as $category)
                        @include('partials.category-card', ['category' => $category, 'index' => $loop->index])
                    @endforeach
                </div>
            @else
                <div class="card mt-14" data-reveal><x-empty-state icon="images" title="Our gallery is being curated" message="New designs will appear here soon. Meanwhile, visit us or send us your reference on WhatsApp." /></div>
            @endif
        </div>
    </section>

    {{-- OFFERS --}}
    @if($offers->isNotEmpty())
        <section class="mx-auto max-w-7xl px-5 py-16 sm:px-6 sm:py-28">
            <div data-reveal>@include('partials.section-heading', ['eyebrow' => 'Limited time', 'title' => 'Special <em class="text-blush-700">Offers</em>'])</div>
            <div class="mt-10 sm:mt-16 grid gap-7 md:grid-cols-{{ min(3, $offers->count()) }}">
                @foreach($offers as $offer)
                    <div class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-blush-800 to-ink-900 p-9 text-cream-50 shadow-soft" data-tilt="7" data-reveal="zoom" style="--i: {{ $loop->index }}">
                        <div class="paisley-bg absolute inset-0 opacity-40"></div>
                        @if($offer->image)<img src="{{ Storage::disk('public')->url($offer->image) }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-25">@endif
                        <div class="relative">
                            @if($offer->badge)<span class="tilt-pop inline-block rounded-full bg-gold-300 px-3 py-1 text-xs font-semibold uppercase tracking-widest text-ink-900">{{ $offer->badge }}</span>@endif
                            <h3 class="tilt-pop mt-6 font-display text-3xl font-semibold">{{ $offer->title }}</h3>
                            <p class="mt-3 text-cream-200/90">{{ $offer->description }}</p>
                            @if($offer->valid_until)<p class="mt-4 text-xs uppercase tracking-widest text-gold-200">Valid till {{ $offer->valid_until->format('d M Y') }}</p>@endif
                            <a href="{{ $offer->button_link ?: route('appointments.create') }}" class="btn btn-gold mt-7">{{ $offer->button_text ?: 'Book now' }} <x-icon name="arrow-right" /></a>
                        </div>
                        <span class="tilt-glare"></span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- WHY CHOOSE US --}}
    @if($why = (array) $settings->get('home_why_choose'))
        <section class="hero-silk grain relative overflow-hidden py-16 sm:py-28 text-cream-100">
            <div class="relative mx-auto max-w-7xl px-6">
                <div class="mx-auto max-w-2xl text-center" data-reveal>
                    <p class="eyebrow text-gold-300">Why choose us</p>
                    <h2 class="mt-4 font-display text-4xl font-semibold sm:text-6xl">The art of the <em class="text-gold-200">perfect fit</em></h2>
                    <div class="gold-rule"></div>
                </div>
                <div class="swipe-row mt-10 sm:mt-16 sm:grid sm:grid-cols-2 sm:gap-6 lg:grid-cols-4">
                    @foreach($why as $item)
                        <div class="relative w-[78%] shrink-0 snap-center rounded-[1.75rem] border border-cream-100/10 bg-cream-50/5 p-7 text-center sm:w-auto sm:p-8 transition hover:border-gold-300/40" data-tilt="12" data-reveal style="--i: {{ $loop->index }}">
                            <span class="tilt-pop mx-auto flex h-16 w-16 items-center justify-center rounded-full border border-gold-300/50 bg-ink-900/40 text-gold-200"><x-icon :name="$item['icon'] ?? 'sparkles'" class="h-7 w-7" /></span>
                            <h3 class="tilt-pop mt-6 font-display text-2xl font-semibold">{{ $item['title'] ?? '' }}</h3>
                            <p class="mt-3 text-sm leading-relaxed text-cream-200/75">{{ $item['text'] ?? '' }}</p>
                            <span class="tilt-glare"></span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- FEATURED DESIGNS --}}
    @if($featuredDesigns->isNotEmpty())
        <section class="mx-auto max-w-7xl px-5 py-16 sm:px-6 sm:py-28">
            <div data-reveal>@include('partials.section-heading', ['eyebrow' => 'Design gallery', 'title' => 'Our <em class="text-blush-700">Featured</em> Creations', 'text' => 'Love a design? Request a similar outfit in your size, fabric and colour.'])</div>
            <div class="mt-10 sm:mt-16 grid grid-cols-2 gap-4 sm:gap-6 md:grid-cols-3">
                @foreach($featuredDesigns as $design)
                    <div data-reveal="zoom" style="--i: {{ $loop->index % 3 }}">@include('partials.design-card', ['design' => $design])</div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- PROCESS: a golden thread stitches through the steps as you scroll --}}
    @if($process = (array) $settings->get('home_process'))
        <div class="bg-cream-50 pt-10">@include('partials.tailor.cut-line', ['label' => 'Measured · Cut · Stitched'])</div>
        <section class="relative overflow-hidden bg-cream-50 py-16 sm:py-28" data-thread>
            <svg class="pointer-events-none absolute inset-x-0 top-40 hidden h-40 w-full md:block" viewBox="0 0 1200 160" preserveAspectRatio="none" aria-hidden="true">
                <path d="M0 80 C 150 10, 250 150, 400 80 S 650 10, 800 80 S 1050 150, 1200 70" fill="none" stroke="#cfa553" stroke-width="2" stroke-linecap="round" />
            </svg>
            <div class="relative mx-auto max-w-7xl px-6">
                <div data-reveal>@include('partials.section-heading', ['eyebrow' => 'How it works', 'title' => 'Our Tailoring <em class="text-blush-700">Process</em>'])</div>
                <ol class="relative mt-10 grid gap-7 sm:mt-20 md:grid-cols-{{ min(5, count($process)) }} md:gap-12">
                    <span class="absolute bottom-8 left-8 top-8 w-px bg-gradient-to-b from-gold-300 via-gold-400 to-gold-300 md:hidden" aria-hidden="true"></span>
                    @foreach($process as $i => $step)
                        <li class="relative flex items-start gap-5 text-left md:block md:text-center" data-reveal style="--i: {{ $i }}">
                            <span class="relative flex h-16 w-16 shrink-0 items-center md:mx-auto justify-center rounded-full bg-white font-display text-3xl font-semibold text-blush-700 shadow-soft ring-1 ring-gold-200">{{ $i + 1 }}</span>
                            <div><h3 class="mt-2 font-display text-2xl font-semibold text-ink-900 md:mt-6">{{ $step['title'] ?? '' }}</h3>
                            <p class="mt-1 text-sm text-ink-500 md:mt-2">{{ $step['text'] ?? '' }}</p></div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    {{-- TESTIMONIALS --}}
    @if($testimonials->isNotEmpty())
        <section class="mx-auto max-w-7xl px-5 py-16 sm:px-6 sm:py-28" x-data="{ page: 0, perPage: window.innerWidth >= 1024 ? 3 : 1, total: {{ $testimonials->count() }} }" @resize.window="perPage = window.innerWidth >= 1024 ? 3 : 1">
            <div data-reveal>@include('partials.section-heading', ['eyebrow' => 'Kind words', 'title' => 'What our <em class="text-blush-700">Customers</em> say'])</div>
            <div class="mt-10 sm:mt-16 grid gap-7 lg:grid-cols-3">
                @foreach($testimonials as $i => $testimonial)
                    <figure class="card relative p-9" data-tilt="6" x-show="Math.floor({{ $i }} / perPage) === page" x-transition.opacity>
                        <x-icon name="quote" class="absolute right-7 top-7 h-12 w-12 text-blush-100" />
                        <div class="flex gap-0.5 text-gold-400">@for($s = 0; $s < $testimonial->rating; $s++)<svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/></svg>@endfor</div>
                        <blockquote class="mt-5 font-display text-xl leading-relaxed text-ink-800">“{{ $testimonial->content }}”</blockquote>
                        <figcaption class="mt-7 flex items-center gap-3">
                            <x-image :src="$testimonial->photo ? Storage::disk('public')->url($testimonial->photo) : null" :alt="$testimonial->name" class="h-12 w-12 rounded-full" icon="user" />
                            <span><span class="block font-medium text-ink-900">{{ $testimonial->name }}</span><span class="text-xs text-ink-400">{{ collect([$testimonial->outfit, $testimonial->location])->filter()->implode(' · ') }}</span></span>
                        </figcaption>
                        <span class="tilt-glare"></span>
                    </figure>
                @endforeach
            </div>
            <div class="mt-10 flex justify-center gap-2" x-show="total > perPage">
                <button class="btn-icon border border-beige-200" @click="page = Math.max(0, page - 1)" aria-label="Previous"><x-icon name="chevron-left" /></button>
                <button class="btn-icon border border-beige-200" @click="page = (page + 1) * perPage < total ? page + 1 : 0" aria-label="Next"><x-icon name="chevron-right" /></button>
            </div>
        </section>
    @endif

    {{-- CONTACT CTA --}}
    <section class="mx-auto max-w-7xl px-6">
        <div class="hero-silk grain relative overflow-hidden rounded-[2.5rem] px-8 py-20 text-cream-50 shadow-soft sm:px-16" data-reveal="zoom">
            <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-gold-300/20 blur-3xl" data-parallax="0.12"></div>
            <div class="relative grid items-center gap-12 lg:grid-cols-2">
                <div>
                    <p class="eyebrow text-gold-200">Visit the boutique</p>
                    <h2 class="mt-4 font-display text-4xl font-semibold leading-tight sm:text-6xl">Let's create your next <em class="text-gold-200">favourite</em> outfit.</h2>
                    <p class="mt-5 text-cream-200/85">Book a measurement or design consultation, or simply drop in. We'd love to meet you.</p>
                    <div class="mt-9 flex flex-wrap gap-3">
                        <a href="{{ route('appointments.create') }}" class="btn btn-gold btn-lg" data-magnetic><x-icon name="calendar-check" /> Book Appointment</a>
                        @if($settings->get('shop_phone'))<a href="tel:{{ $settings->get('shop_phone') }}" class="btn btn-lg border border-cream-100/40 text-cream-50 hover:bg-cream-50/10" data-magnetic><x-icon name="phone" /> Call {{ $settings->get('shop_phone') }}</a>@endif
                    </div>
                </div>
                <ul class="space-y-4 text-cream-100">
                    @if($settings->fullAddress())<li class="flex gap-3"><x-icon name="map-pin" class="mt-1 h-5 w-5 shrink-0 text-gold-200" /> <span>{{ $settings->fullAddress() }}@if($settings->get('shop_map_directions'))<a href="{{ $settings->get('shop_map_directions') }}" target="_blank" rel="noopener" class="mt-1 flex items-center gap-1 text-sm text-gold-200 underline-offset-4 hover:underline">Get directions <x-icon name="arrow-up-right" class="h-3.5 w-3.5" /></a>@endif</span></li>@endif
                    @if($settings->get('shop_email'))<li class="flex gap-3"><x-icon name="mail" class="mt-1 h-5 w-5 shrink-0 text-gold-200" /> {{ $settings->get('shop_email') }}</li>@endif
                    @foreach((array) $settings->get('opening_hours') as $row)
                        <li class="flex gap-3"><x-icon name="clock" class="mt-1 h-5 w-5 shrink-0 text-gold-200" /> <span><strong class="font-medium">{{ $row['day'] ?? '' }}:</strong> {{ $row['hours'] ?? '' }}</span></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>
@endsection
