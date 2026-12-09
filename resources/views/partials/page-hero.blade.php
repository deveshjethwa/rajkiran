<section class="relative overflow-hidden border-b border-beige-200/60">
    <div class="paisley-bg absolute inset-0"></div>
    <div class="absolute -right-20 -top-24 h-80 w-80 rounded-full bg-blush-200/50 blur-3xl" data-parallax="0.2"></div>
    <div class="absolute -bottom-24 left-10 h-72 w-72 rounded-full bg-gold-200/40 blur-3xl" data-parallax="-0.15"></div>
    <svg class="pointer-events-none absolute inset-x-0 bottom-6 h-16 w-full opacity-70" viewBox="0 0 1200 60" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 30 C 200 0, 300 60, 600 30 S 1000 0, 1200 30" fill="none" stroke="#dfc07a" stroke-width="1.2" stroke-dasharray="6 8" />
    </svg>
    <div class="relative mx-auto max-w-7xl px-6 py-20 text-center sm:py-24">
        @isset($eyebrow)<p class="eyebrow animate-fade-up">{{ $eyebrow }}</p>@endisset
        <h1 class="mt-4 font-display text-5xl font-semibold text-ink-900 sm:text-7xl"><span class="line-mask"><span>{!! $title !!}</span></span></h1>
        @isset($subtitle)<p class="mx-auto mt-5 max-w-2xl text-lg text-ink-500 animate-fade-up">{{ $subtitle }}</p>@endisset
        <nav class="mt-7 flex justify-center gap-2 text-xs uppercase tracking-[0.2em] text-ink-400" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-blush-700">Home</a><span>/</span><span class="text-blush-700">{{ $crumb ?? strip_tags($title) }}</span>
        </nav>
    </div>
</section>
