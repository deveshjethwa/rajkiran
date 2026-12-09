<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
    <title>@yield('title', 'Dashboard') | {{ $settings->shopName() }} Admin</title>
    <meta name="robots" content="noindex">
</head>
@php
    $user = auth()->user();
    $can = fn (string $permission) => $user->hasPermission($permission);
    $unread = $user->unreadNotifications()->latest()->take(8)->get();
    $unreadCount = $user->unreadNotifications()->count();
    $nav = [
        ['Overview', [
            ['Dashboard', 'admin.dashboard', 'layout-dashboard', true, 'admin.dashboard'],
        ]],
        ['Tailoring', [
            ['Orders', 'admin.orders.index', 'shopping-bag', $can('orders'), 'admin.orders.*'],
            ['Customers', 'admin.customers.index', 'users', $can('customers'), 'admin.customers.*'],
            ['Measurements', 'admin.measurements.index', 'ruler', $can('measurements'), 'admin.measurements.*'],
            ['Appointments', 'admin.appointments.index', 'calendar-days', $can('appointments'), 'admin.appointments.*'],
            ['Enquiries', 'admin.enquiries.index', 'message-square-heart', $can('enquiries'), 'admin.enquiries.*'],
        ]],
        ['Billing', [
            ['Payments', 'admin.payments.index', 'wallet', $can('payments'), 'admin.payments.*'],
            ['Invoices', 'admin.invoices.index', 'receipt', $can('payments'), 'admin.invoices.*'],
            ['Reports', 'admin.reports.index', 'chart-line', $can('reports'), 'admin.reports.*'],
        ]],
        ['Catalogue', [
            ['Categories', 'admin.categories.index', 'layers', $can('catalog'), 'admin.categories.*'],
            ['Services', 'admin.services.index', 'scissors', $can('catalog'), 'admin.services.*'],
            ['Design Gallery', 'admin.designs.index', 'images', $can('catalog'), 'admin.designs.*'],
        ]],
        ['Stock', [
            ['Inventory', 'admin.inventory.index', 'boxes', $can('inventory'), 'admin.inventory.*'],
            ['Suppliers', 'admin.suppliers.index', 'truck', $can('inventory'), 'admin.suppliers.*'],
        ]],
        ['Website', [
            ['Homepage Banners', 'admin.banners.index', 'image', $can('content'), 'admin.banners.*'],
            ['Testimonials', 'admin.testimonials.index', 'quote', $can('content'), 'admin.testimonials.*'],
            ['Offers', 'admin.offers.index', 'gift', $can('content'), 'admin.offers.*'],
            ['Pages', 'admin.pages.index', 'book-open', $can('content'), 'admin.pages.*'],
        ]],
        ['System', [
            ['WhatsApp', 'admin.whatsapp.index', 'message-circle', $can('whatsapp'), 'admin.whatsapp.index'],
            ['Message Templates', 'admin.whatsapp.templates', 'notebook-pen', $user->isAdmin(), 'admin.whatsapp.templates'],
            ['Measurement Forms', 'admin.measurement-templates.index', 'list-checks', $user->isAdmin(), 'admin.measurement-templates.*'],
            ['Team & Roles', 'admin.staff.index', 'shield-check', $user->isAdmin(), 'admin.staff.*'],
            ['Settings', 'admin.settings.edit', 'settings', $user->isAdmin(), 'admin.settings.*'],
        ]],
    ];
@endphp
<body class="min-h-screen bg-cream-100" x-data="{ sidebar: false }">
    {{-- Sidebar --}}
    <div x-show="sidebar" x-cloak class="fixed inset-0 z-40 bg-ink-900/40 backdrop-blur-sm lg:hidden" @click="sidebar = false" x-transition.opacity></div>
    <aside class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-beige-200/70 bg-cream-50 transition duration-300 lg:translate-x-0"
           :class="sidebar && 'translate-x-0'">
        <div class="flex h-20 items-center justify-between px-5">
            <a href="{{ route('admin.dashboard') }}">@include('partials.logo')</a>
            <button class="btn-icon lg:hidden" @click="sidebar = false"><x-icon name="x" /></button>
        </div>
        <nav class="flex-1 overflow-y-auto px-3 pb-6">
            @foreach($nav as [$heading, $links])
                @php $visible = collect($links)->filter(fn ($l) => $l[3]); @endphp
                @if($visible->isNotEmpty())
                    <p class="side-heading">{{ $heading }}</p>
                    @foreach($visible as [$label, $route, $icon, $allowed, $pattern])
                        <a href="{{ route($route) }}" @class(['side-link', 'active' => request()->routeIs($pattern)])>
                            <x-icon :name="$icon" /> <span>{{ $label }}</span>
                        </a>
                    @endforeach
                @endif
            @endforeach
        </nav>
        <div class="border-t border-beige-200/70 p-3">
            <a href="{{ route('home') }}" target="_blank" class="side-link"><x-icon name="globe" /> View Website <x-icon name="arrow-up-right" class="ml-auto !h-3.5 !w-3.5" /></a>
            @if($user->isStaff())
                <a href="{{ route('staff.dashboard') }}" class="side-link"><x-icon name="scissors" /> My Work (Staff Portal)</a>
            @endif
        </div>
    </aside>

    <div class="lg:pl-72">
        {{-- Header --}}
        <header class="sticky top-0 z-30 border-b border-beige-200/70 bg-cream-100/85 backdrop-blur">
            <div class="flex h-16 items-center gap-3 px-4 sm:px-6">
                <button class="btn-icon lg:hidden" @click="sidebar = true" aria-label="Open menu"><x-icon name="menu" class="h-5 w-5" /></button>
                <form action="{{ route('admin.search') }}" class="relative hidden max-w-md flex-1 sm:block">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-400" />
                    <input type="search" name="q" value="{{ request()->routeIs('admin.search') ? request('q') : '' }}" placeholder="Search customers, phone, order #…" class="input rounded-full border-transparent bg-white/80 pl-10">
                </form>
                <div class="ml-auto flex items-center gap-1.5">
                    @if($can('orders'))
                        <a href="{{ route('admin.orders.create') }}" class="btn btn-primary btn-sm hidden md:inline-flex"><x-icon name="plus" /> New Order</a>
                    @endif

                    {{-- Notifications --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button class="btn-icon relative" @click="open = !open" aria-label="Notifications">
                            <x-icon name="bell" class="h-5 w-5" />
                            @if($unreadCount)<span class="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-blush-600 px-1 text-[10px] font-semibold text-white">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>@endif
                        </button>
                        <div x-show="open" x-transition x-cloak class="card absolute right-0 mt-2 w-80 overflow-hidden">
                            <div class="flex items-center justify-between border-b border-beige-100 px-4 py-3">
                                <p class="font-display text-lg font-semibold">Notifications</p>
                                @if($unreadCount)
                                    <form method="POST" action="{{ route('admin.notifications.read') }}" data-ajax>@csrf<button class="text-xs text-blush-700 hover:underline">Mark all read</button></form>
                                @endif
                            </div>
                            <div class="max-h-96 overflow-y-auto">
                                @forelse($unread as $notification)
                                    <a href="{{ route('admin.notifications.open', $notification->id) }}" class="flex gap-3 border-b border-beige-100 px-4 py-3 hover:bg-cream-50">
                                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blush-50 text-blush-700"><x-icon :name="$notification->data['icon'] ?? 'bell'" /></span>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-medium text-ink-900">{{ $notification->data['title'] ?? 'Notification' }}</span>
                                            <span class="block text-xs text-ink-500">{{ $notification->data['message'] ?? '' }}</span>
                                            <span class="mt-0.5 block text-[11px] text-ink-400">{{ $notification->created_at->diffForHumans() }}</span>
                                        </span>
                                    </a>
                                @empty
                                    <p class="px-4 py-8 text-center text-sm text-ink-400">You're all caught up ✨</p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- User menu --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button class="flex items-center gap-2 rounded-full py-1 pl-1 pr-2 hover:bg-white" @click="open = !open">
                            @if($user->avatar)
                                <img src="{{ Storage::disk('public')->url($user->avatar) }}" class="h-8 w-8 rounded-full object-cover" alt="">
                            @else
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-blush-600 to-blush-800 text-xs font-semibold text-white">{{ $user->initials() }}</span>
                            @endif
                            <span class="hidden text-left md:block">
                                <span class="block text-sm font-medium leading-tight">{{ $user->name }}</span>
                                <span class="block text-[11px] text-ink-400">{{ $user->role->label() }}</span>
                            </span>
                            <x-icon name="chevron-down" class="h-3.5 w-3.5 text-ink-400" />
                        </button>
                        <div x-show="open" x-transition x-cloak class="card absolute right-0 mt-2 w-52 overflow-hidden p-1.5">
                            <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-cream-100"><x-icon name="user" /> My Profile</a>
                            @if($user->isAdmin())<a href="{{ route('admin.settings.edit') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-cream-100"><x-icon name="settings" /> Settings</a>@endif
                            <form method="POST" action="{{ route('logout') }}">@csrf<button class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-rose-600 hover:bg-rose-50"><x-icon name="log-out" /> Sign out</button></form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main class="px-4 py-6 sm:px-6 lg:px-8">
            @yield('content')
        </main>
    </div>

    @include('partials.ui')
    @stack('scripts')
</body>
</html>
