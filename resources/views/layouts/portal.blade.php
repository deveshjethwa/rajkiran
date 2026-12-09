<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
    <title>@yield('title', 'My Account') | {{ $settings->shopName() }}</title>
    <meta name="robots" content="noindex">
</head>
@php
    $user = auth()->user();
    $links = $user->isStaff()
        ? [
            ['Dashboard', 'staff.dashboard', 'layout-dashboard', 'staff.dashboard'],
            ['My Orders', 'staff.orders.index', 'clipboard-list', 'staff.orders.*'],
            ['Profile', 'staff.profile.edit', 'user', 'staff.profile.*'],
        ]
        : [
            ['Overview', 'customer.dashboard', 'layout-dashboard', 'customer.dashboard'],
            ['My Orders', 'customer.orders.index', 'shopping-bag', 'customer.orders.*'],
            ['Measurements', 'customer.measurements.index', 'ruler', 'customer.measurements.*'],
            ['Appointments', 'customer.appointments.index', 'calendar-days', 'customer.appointments.*'],
            ['Invoices', 'customer.invoices.index', 'receipt', 'customer.invoices.*'],
            ['Payments', 'customer.payments.index', 'wallet', 'customer.payments.*'],
            ['Enquiries', 'customer.enquiries.index', 'message-square-heart', 'customer.enquiries.*'],
            ['Profile', 'customer.profile.edit', 'user', 'customer.profile.*'],
        ];
@endphp
<body class="min-h-screen bg-cream-100" x-data="{ menu: false }">
    <header class="sticky top-0 z-30 border-b border-beige-200/70 bg-cream-50/90 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-7xl items-center gap-4 px-4 sm:px-6">
            <a href="{{ route('home') }}">@include('partials.logo')</a>
            <span class="hidden rounded-full bg-blush-50 px-3 py-1 text-[11px] font-medium uppercase tracking-widest text-blush-700 sm:inline">{{ $user->isStaff() ? 'Staff Portal' : 'My Account' }}</span>
            <div class="ml-auto flex items-center gap-2">
                @if($user->isStaff() && $user->canAccessBackOffice())
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline btn-sm hidden sm:inline-flex"><x-icon name="layout-dashboard" /> Back Office</a>
                @endif
                @if($user->isCustomer())
                    <a href="{{ route('appointments.create') }}" class="btn btn-primary btn-sm hidden sm:inline-flex"><x-icon name="calendar-plus" /> Book Appointment</a>
                @endif
                <span class="hidden text-right md:block">
                    <span class="block text-sm font-medium leading-tight">{{ $user->name }}</span>
                    <span class="block text-[11px] text-ink-400">{{ $user->isStaff() ? ($user->designation ?: 'Staff') : ($user->customer?->customer_code ?? 'Customer') }}</span>
                </span>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-icon" title="Sign out"><x-icon name="log-out" class="h-5 w-5" /></button></form>
                <button class="btn-icon lg:hidden" @click="menu = !menu"><x-icon name="menu" class="h-5 w-5" /></button>
            </div>
        </div>
    </header>

    <div class="mx-auto flex max-w-7xl gap-8 px-4 py-6 sm:px-6 lg:py-10">
        <aside class="hidden lg:block lg:w-60 lg:shrink-0" :class="menu && '!block fixed inset-x-4 top-20 z-20 lg:static'">
            <nav class="card space-y-0.5 p-2 lg:sticky lg:top-24">
                @foreach($links as [$label, $route, $icon, $pattern])
                    <a href="{{ route($route) }}" @class(['side-link', 'active' => request()->routeIs($pattern)])><x-icon :name="$icon" /> {{ $label }}</a>
                @endforeach
                @if($settings->whatsappNumber())
                    <a href="{{ \App\Support\WhatsAppLink::shop('Hello, I am '.$user->name.'. ') }}" target="_blank" rel="noopener" class="side-link text-emerald-700 hover:bg-emerald-50 hover:text-emerald-800"><x-icon name="message-circle" /> WhatsApp Us</a>
                @endif
            </nav>
        </aside>
        <main class="min-w-0 flex-1">
            @yield('content')
        </main>
    </div>

    @include('partials.ui')
    @stack('scripts')
</body>
</html>
