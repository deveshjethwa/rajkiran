@extends('layouts.portal')
@section('title', 'Staff Dashboard')

@section('content')
    <div class="mb-8"><p class="text-sm text-ink-400">Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }},</p><h1 class="font-display text-4xl font-semibold">{{ auth()->user()->name }}</h1></div>
    <div class="mb-8 grid grid-cols-2 gap-4 xl:grid-cols-4">
        <x-stat-card label="Open orders" :value="$stats['open']" icon="clipboard-list" />
        <x-stat-card label="Overdue" :value="$stats['overdue']" icon="triangle-alert" />
        <x-stat-card label="Trials (7 days)" :value="$stats['trials']" icon="shirt" />
        <x-stat-card label="Completed this month" :value="$stats['completed']" icon="circle-check" />
    </div>
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-header"><h2 class="card-title">My work queue</h2><a href="{{ route('staff.orders.index') }}" class="text-sm text-blush-700 hover:underline">All orders</a></div>
            @forelse($orders as $order)
                <a href="{{ route('staff.orders.show', $order) }}" class="flex flex-wrap items-center justify-between gap-3 border-b border-beige-100 px-5 py-4 last:border-0 hover:bg-cream-50">
                    <div><p class="font-medium">{{ $order->order_number }} @if($order->priority === 'urgent')<x-badge color="rose">Urgent</x-badge>@endif</p><p class="text-xs text-ink-400">{{ $order->customer?->name }} · {{ $order->items->pluck('garment_name')->implode(', ') }}</p></div>
                    <div class="text-right"><x-status-badge :status="$order->status" /><p class="mt-1 text-xs {{ $order->isOverdue() ? 'font-medium text-rose-600' : 'text-ink-400' }}">{{ $order->delivery_date ? 'Due '.$order->delivery_date->format('d M') : 'No due date' }}</p></div>
                </a>
            @empty
                <x-empty-state icon="clipboard-list" title="Nothing assigned" message="Orders assigned to you will appear here." />
            @endforelse
        </div>
        <div class="space-y-6">
            @foreach(['Upcoming trials' => [$trials, 'trial_date'], 'Upcoming deliveries' => [$deliveries, 'delivery_date']] as $heading => [$list, $field])
                <div class="card">
                    <div class="card-header"><h2 class="card-title">{{ $heading }}</h2></div>
                    @forelse($list as $order)
                        <a href="{{ route('staff.orders.show', $order) }}" class="flex justify-between border-b border-beige-100 px-5 py-3 text-sm last:border-0 hover:bg-cream-50"><span>{{ $order->order_number }} <span class="text-ink-400">{{ $order->customer?->name }}</span></span><span class="font-medium">{{ $order->{$field}->format('D d M') }}</span></a>
                    @empty
                        <p class="px-5 py-5 text-sm text-ink-400">None in the next 7 days.</p>
                    @endforelse
                </div>
            @endforeach
        </div>
    </div>
@endsection
