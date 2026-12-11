<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
    @php
        $metaTitle = trim($__env->yieldContent('title')) ? trim($__env->yieldContent('title')).' | '.$settings->shopName() : $settings->get('seo_title');
        $metaDescription = trim($__env->yieldContent('description')) ?: $settings->get('seo_description');
    @endphp
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="keywords" content="{{ $settings->get('seo_keywords') }}">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    @if($settings->imageUrl('seo_og_image'))<meta property="og:image" content="{{ $settings->imageUrl('seo_og_image') }}">@endif
    <link rel="canonical" href="{{ url()->current() }}">
    <script>
        (function (d) {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            d.classList.add('js-motion');
            try { if (Date.now() - Number(localStorage.getItem('rk-intro') || 0) < 6048e5) d.classList.add('intro-seen'); } catch (e) {}
            /* Never leave content hidden if the motion script fails to load. */
            setTimeout(function () { if (!d.classList.contains('experience-ready')) d.classList.remove('js-motion'); }, 4000);
        })(document.documentElement);
    </script>
</head>
{{-- The home hero runs full-bleed under a transparent header. --}}
@php $immersiveHero = request()->routeIs('home'); @endphp
<body class="min-h-screen pb-[calc(4.25rem+env(safe-area-inset-bottom))] md:pb-0" data-experience x-data="{ mobileNav: false, scrolled: window.scrollY > 24 }" @scroll.window="scrolled = window.scrollY > 24">
    @if($immersiveHero)
        {{-- First visit: shears cut the curtain open. Pure CSS, so it also clears itself without JavaScript. --}}
        <div id="intro-curtain" aria-hidden="true">
            <span class="curtain-half is-left"></span>
            <span class="curtain-half is-right"></span>
            <span class="curtain-seam"></span>
            <span class="curtain-shears">@include('partials.tailor.scissors', ['class' => 'h-full w-full'])</span>
            <div class="curtain-brand text-center">
                <p class="monogram">RK</p>
                <p class="mt-3 text-[11px] uppercase tracking-[0.5em] text-ink-500">{{ $settings->shopName() }}</p>
            </div>
        </div>
    @endif
    <div class="tape-progress" aria-hidden="true"><span></span></div>
    {{-- Top announcement bar --}}
    <div class="hidden bg-blush-800 text-cream-100 md:block">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-2 text-xs tracking-wide">
            <div class="flex items-center gap-5">
                @if($settings->get('shop_phone'))<a href="tel:{{ $settings->get('shop_phone') }}" class="flex items-center gap-1.5 hover:text-gold-200"><x-icon name="phone" class="h-3.5 w-3.5" /> {{ $settings->get('shop_phone') }}</a>@endif
                @if($settings->get('shop_email'))<a href="mailto:{{ $settings->get('shop_email') }}" class="flex items-center gap-1.5 hover:text-gold-200"><x-icon name="mail" class="h-3.5 w-3.5" /> {{ $settings->get('shop_email') }}</a>@endif
            </div>
            <p class="text-gold-200">{{ $settings->get('shop_tagline') }}</p>
        </div>
    </div>

    <header class="sticky top-0 z-40 transition duration-300" :class="scrolled ? 'bg-cream-50/95 shadow-card backdrop-blur' : '{{ $immersiveHero ? 'bg-transparent' : 'bg-cream-100/80 backdrop-blur' }}'">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-4 py-3.5 sm:px-6">
            <a href="{{ route('home') }}" aria-label="{{ $settings->shopName() }} home">@include('partials.logo')</a>

            <nav class="hidden items-center gap-7 lg:flex" aria-label="Main">
                <a href="{{ route('home') }}" @class(['nav-link', 'active' => request()->routeIs('home')])>Home</a>
                <a href="{{ route('about') }}" @class(['nav-link', 'active' => request()->routeIs('about')])>About</a>
                <a href="{{ route('services.index') }}" @class(['nav-link', 'active' => request()->routeIs('services.*')])>Services</a>
                <div class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                    <a href="{{ route('gallery.index') }}" @class(['nav-link flex items-center gap-1', 'active' => request()->routeIs('gallery.*')])>Designs <x-icon name="chevron-down" class="h-3.5 w-3.5" /></a>
                    <div x-show="open" x-transition x-cloak class="absolute left-1/2 top-full w-60 -translate-x-1/2 pt-3">
                        <div class="card overflow-hidden p-2">
                            <a href="{{ route('gallery.index') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-blush-50">All Designs</a>
                            @foreach($menuCategories as $menuCategory)
                                <a href="{{ route('gallery.category', $menuCategory) }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-blush-50">{{ $menuCategory->name }}</a>
                            @endforeach
                        </div>
                    </div>
                </div>
                @if($bridal = $menuCategories->firstWhere('slug', 'bridal-wear'))
                    <a href="{{ route('gallery.category', $bridal) }}" @class(['nav-link', 'active' => request()->is('designs/bridal-wear')])>Bridal</a>
                @endif
                <a href="{{ route('contact') }}" @class(['nav-link', 'active' => request()->routeIs('contact')])>Contact</a>
            </nav>

            <div class="flex items-center gap-2">
                @auth
                    <a href="{{ auth()->user()->homeRoute() }}" class="btn-icon hidden sm:inline-flex" title="My account"><x-icon name="user" class="h-5 w-5" /></a>
                @else
                    <a href="{{ route('login') }}" class="header-link hidden text-[13px] font-medium uppercase tracking-[0.16em] text-ink-700 hover:text-blush-700 sm:block">Login</a>
                @endauth
                <a href="{{ route('appointments.create') }}" class="btn btn-primary hidden sm:inline-flex" data-magnetic><x-icon name="calendar-check" /> Book Appointment</a>
                <button class="btn-icon lg:hidden" @click="mobileNav = true" aria-label="Open menu"><x-icon name="menu" class="h-6 w-6" /></button>
            </div>
        </div>
    </header>

    {{-- Mobile navigation --}}
    <div x-show="mobileNav" x-cloak class="fixed inset-0 z-50 lg:hidden">
        <div class="absolute inset-0 bg-ink-900/40 backdrop-blur-sm" @click="mobileNav = false" x-transition.opacity></div>
        <aside class="absolute inset-y-0 right-0 flex w-80 max-w-[85%] flex-col overflow-y-auto bg-cream-50 p-6 shadow-2xl" x-transition:enter="transition duration-300" x-transition:enter-start="translate-x-full" x-transition:leave="transition duration-200" x-transition:leave-end="translate-x-full">
            <div class="mb-8 flex items-center justify-between">
                @include('partials.logo')
                <button class="btn-icon" @click="mobileNav = false" aria-label="Close menu"><x-icon name="x" class="h-5 w-5" /></button>
            </div>
            <nav class="flex flex-col gap-1 text-base">
                <a href="{{ route('home') }}" class="rounded-lg px-3 py-2.5 hover:bg-blush-50">Home</a>
                <a href="{{ route('about') }}" class="rounded-lg px-3 py-2.5 hover:bg-blush-50">About Us</a>
                <a href="{{ route('services.index') }}" class="rounded-lg px-3 py-2.5 hover:bg-blush-50">Our Services</a>
                <a href="{{ route('gallery.index') }}" class="rounded-lg px-3 py-2.5 hover:bg-blush-50">Design Gallery</a>
                @foreach($menuCategories as $menuCategory)
                    <a href="{{ route('gallery.category', $menuCategory) }}" class="rounded-lg px-3 py-2 pl-7 text-sm text-ink-500 hover:bg-blush-50">{{ $menuCategory->name }}</a>
                @endforeach
                <a href="{{ route('contact') }}" class="rounded-lg px-3 py-2.5 hover:bg-blush-50">Contact Us</a>
                @auth
                    <a href="{{ auth()->user()->homeRoute() }}" class="rounded-lg px-3 py-2.5 hover:bg-blush-50">My Account</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg px-3 py-2.5 hover:bg-blush-50">Login</a>
                    <a href="{{ route('register') }}" class="rounded-lg px-3 py-2.5 hover:bg-blush-50">Create Account</a>
                @endauth
            </nav>
            <a href="{{ route('appointments.create') }}" class="btn btn-primary mt-8"><x-icon name="calendar-check" /> Book Appointment</a>
        </aside>
    </div>

    <main @class(['-mt-[72px]' => $immersiveHero])>
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="relative mt-24 overflow-hidden bg-ink-900 text-cream-200">
        <div class="paisley-bg absolute inset-0 opacity-40"></div>
        <div class="relative mx-auto grid max-w-7xl gap-12 px-6 py-16 md:grid-cols-2 lg:grid-cols-4">
            <div>
                @include('partials.logo', ['light' => true])
                <p class="mt-5 text-sm leading-relaxed text-cream-200/80">{{ $settings->get('footer_about') }}</p>
                <div class="mt-6 flex gap-2">
                    @foreach(['social_instagram' => 'camera', 'social_facebook' => 'thumbs-up', 'social_youtube' => 'play', 'social_pinterest' => 'pin'] as $key => $icon)
                        @if($settings->get($key))
                            <a href="{{ $settings->get($key) }}" target="_blank" rel="noopener" class="flex h-9 w-9 items-center justify-center rounded-full border border-cream-200/20 transition hover:border-gold-300 hover:text-gold-200" aria-label="{{ ucfirst(str_replace('social_', '', $key)) }}"><x-icon :name="$icon" /></a>
                        @endif
                    @endforeach
                </div>
            </div>
            <div>
                <h4 class="font-display text-xl text-gold-200">Explore</h4>
                <ul class="mt-4 space-y-2 text-sm text-cream-200/80">
                    <li><a href="{{ route('about') }}" class="hover:text-gold-200">About Us</a></li>
                    <li><a href="{{ route('services.index') }}" class="hover:text-gold-200">Our Services</a></li>
                    <li><a href="{{ route('gallery.index') }}" class="hover:text-gold-200">Design Gallery</a></li>
                    <li><a href="{{ route('appointments.create') }}" class="hover:text-gold-200">Book Appointment</a></li>
                    <li><a href="{{ route('contact') }}" class="hover:text-gold-200">Contact Us</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-gold-200">Customer Login</a></li>
                </ul>
            </div>
            <div>
                <h4 class="font-display text-xl text-gold-200">Collections</h4>
                <ul class="mt-4 space-y-2 text-sm text-cream-200/80">
                    @foreach($menuCategories->take(7) as $menuCategory)
                        <li><a href="{{ route('gallery.category', $menuCategory) }}" class="hover:text-gold-200">{{ $menuCategory->name }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h4 class="font-display text-xl text-gold-200">Visit Us</h4>
                <ul class="mt-4 space-y-3 text-sm text-cream-200/80">
                    @if($settings->fullAddress())<li class="flex gap-2.5"><x-icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-gold-300" /> @if($settings->get('shop_map_directions'))<a href="{{ $settings->get('shop_map_directions') }}" target="_blank" rel="noopener" class="hover:text-gold-200">{{ $settings->fullAddress() }}</a>@else{{ $settings->fullAddress() }}@endif</li>@endif
                    @if($settings->get('shop_phone'))<li class="flex gap-2.5"><x-icon name="phone" class="mt-0.5 h-4 w-4 shrink-0 text-gold-300" /> <a href="tel:{{ $settings->get('shop_phone') }}">{{ $settings->get('shop_phone') }}</a></li>@endif
                    @if($settings->get('shop_email'))<li class="flex gap-2.5"><x-icon name="mail" class="mt-0.5 h-4 w-4 shrink-0 text-gold-300" /> <a href="mailto:{{ $settings->get('shop_email') }}">{{ $settings->get('shop_email') }}</a></li>@endif
                    @foreach((array) $settings->get('opening_hours') as $row)
                        <li class="flex gap-2.5"><x-icon name="clock" class="mt-0.5 h-4 w-4 shrink-0 text-gold-300" /> <span><span class="text-cream-100">{{ $row['day'] ?? '' }}</span><br>{{ $row['hours'] ?? '' }}</span></li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="relative border-t border-cream-200/10">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-6 py-5 text-xs text-cream-200/60 sm:flex-row">
                <p>{{ $settings->get('footer_copyright') ?: '© '.now()->year.' '.$settings->shopName().'. All rights reserved.' }}</p>
                <div class="flex gap-5">
                    <a href="{{ route('privacy') }}" class="hover:text-gold-200">Privacy Policy</a>
                    <a href="{{ route('terms') }}" class="hover:text-gold-200">Terms &amp; Conditions</a>
                </div>
            </div>
        </div>
    </footer>

    {{-- Floating WhatsApp --}}
    @if($settings->whatsappNumber())
        <a href="{{ \App\Support\WhatsAppLink::shop('Hello '.$settings->shopName().', I would like to know more about your tailoring services.') }}" target="_blank" rel="noopener"
           class="fixed bottom-5 right-5 z-40 hidden h-14 w-14 md:flex items-center justify-center rounded-full bg-[#25D366] text-white shadow-xl ring-4 ring-white/70 transition hover:scale-105" aria-label="Chat on WhatsApp">
            <svg viewBox="0 0 24 24" class="h-7 w-7" fill="currentColor"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1s-.5-.1-.7.1-.8 1-.9 1.2-.3.2-.6.1a8.2 8.2 0 0 1-4-3.5c-.3-.5.3-.5.9-1.6.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6a1.1 1.1 0 0 0-.8.4 3.4 3.4 0 0 0-1 2.5 5.9 5.9 0 0 0 1.2 3.1 13.5 13.5 0 0 0 5.2 4.6c1.9.8 2.7.9 3.6.8a3.1 3.1 0 0 0 2-1.4 2.5 2.5 0 0 0 .2-1.4c-.1-.1-.3-.2-.6-.4ZM12 21.8a9.9 9.9 0 0 1-5-1.4l-.4-.2-3.7 1 1-3.6-.3-.4a9.8 9.8 0 1 1 8.4 4.6Zm8.4-18.2A11.8 11.8 0 0 0 1.9 17.9L.2 24l6.3-1.6a11.8 11.8 0 0 0 5.6 1.4 11.8 11.8 0 0 0 8.3-20.2Z"/></svg>
        </a>
    @endif

    @include('partials.mobile-dock')

    @include('partials.ui')
    @stack('scripts')
</body>
</html>
