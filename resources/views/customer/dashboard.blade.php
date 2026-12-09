@extends('layouts.portal')
@section('title', 'My Account')

@section('content')
    <div class="mb-8">
        <p class="text-sm text-ink-400">Welcome back,</p>
        <h1 class="font-display text-4xl font-semibold">{{ $customer->name }}</h1>
        <p class="text-sm text-ink-500">Customer ID {{ $customer->customer_code }}</p>
    </div>

    <div class="mb-8 grid grid-cols-2 gap-4 xl:grid-cols-4">
        <x-stat-card label="Orders" :value="$stats['orders']" icon="shopping-bag" />
        <x-stat-card label="Measurement records" :value="$stats['measurements']" icon="ruler" />
        <x-stat-card label="Total paid" :value="\App\Support\Money::format($stats['paid'])" icon="wallet" />
        <x-stat-card label="Balance due" :value="\App\Support\Money::format($stats['outstanding'])" icon="receipt" />
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-header"><h2 class="card-title">Active orders</h2><a href="{{ route('customer.orders.index') }}" class="text-sm text-blush-700 hover:underline">View all</a></div>
            @forelse($activeOrders as $order)
                <a href="{{ route('customer.orders.show', $order) }}" class="block border-b border-beige-100 p-5 last:border-0 hover:bg-cream-50">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div><p class="font-medium">{{ $order->order_number }}</p><p class="text-xs text-ink-400">{{ $order->items->pluck('garment_name')->implode(', ') }}</p></div>
                        <div class="text-right"><x-status-badge :status="$order->status" />@if($order->delivery_date)<p class="mt-1 text-xs text-ink-400">Delivery {{ $order->delivery_date->format('d M Y') }}</p>@endif</div>
                    </div>
                    <div class="h-1.5 overflow-hidden rounded-full bg-beige-100"><div class="h-full rounded-full bg-gradient-to-r from-blush-500 to-gold-400" style="width: {{ $order->progress }}%"></div></div>
                </a>
            @empty
                <x-empty-state icon="shopping-bag" title="No active orders" message="Your current orders and their progress will appear here." />
            @endforelse
        </div>
        <div class="card">
            <div class="card-header"><h2 class="card-title">Upcoming visits</h2></div>
            @forelse($upcomingAppointments as $appointment)
                <div class="border-b border-beige-100 px-5 py-4 last:border-0">
                    <div class="flex items-center justify-between"><p class="font-medium">{{ $appointment->appointment_date->format('D, d M') }} · {{ $appointment->timeLabel() }}</p><x-badge :color="$appointment->status->color()">{{ $appointment->status->label() }}</x-badge></div>
                    <p class="text-sm text-ink-500">{{ $appointment->purpose }}</p>
                </div>
            @empty
                <div class="p-5 text-center"><p class="mb-3 text-sm text-ink-400">No upcoming appointments.</p><a href="{{ route('appointments.create') }}" class="btn btn-primary btn-sm"><x-icon name="calendar-plus" /> Book now</a></div>
            @endforelse
        </div>
    </div>
@endsection
