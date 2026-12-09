<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
    <title>@yield('title') | {{ $settings->shopName() }}</title>
    <meta name="robots" content="noindex">
</head>
<body class="min-h-screen">
    <div class="grid min-h-screen lg:grid-cols-2">
        <div class="relative hidden overflow-hidden bg-gradient-to-br from-blush-800 via-blush-700 to-ink-900 lg:block">
            <div class="paisley-bg absolute inset-0 opacity-50"></div>
            <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-gold-300/20 blur-3xl"></div>
            <div class="absolute -bottom-32 -left-16 h-96 w-96 rounded-full bg-blush-300/20 blur-3xl"></div>
            <div class="relative flex h-full flex-col justify-between p-12 text-cream-100">
                <a href="{{ route('home') }}">@include('partials.logo', ['light' => true])</a>
                <div>
                    <p class="eyebrow text-gold-200">Made to measure</p>
                    <h2 class="mt-4 font-display text-5xl font-semibold leading-tight">Every stitch,<br><em class="text-gold-200">crafted for you.</em></h2>
                    <p class="mt-5 max-w-md text-cream-200/80">Track your orders, view saved measurements, download invoices and book your next fitting — all in one place.</p>
                </div>
                <p class="text-xs text-cream-200/60">© {{ now()->year }} {{ $settings->shopName() }}</p>
            </div>
        </div>
        <div class="flex items-center justify-center px-5 py-12 sm:px-10">
            <div class="w-full max-w-md animate-fade-up">
                <a href="{{ route('home') }}" class="mb-10 inline-block lg:hidden">@include('partials.logo')</a>
                @yield('content')
            </div>
        </div>
    </div>
    @include('partials.ui')
</body>
</html>
