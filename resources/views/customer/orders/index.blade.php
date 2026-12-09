@extends('layouts.portal')
@section('title', 'My Orders')

@section('content')
    <x-page-header title="My Orders" />
    <div class="mb-4 flex gap-2">
        @foreach(['' => 'All', 'active' => 'In progress', 'completed' => 'Delivered'] as $value => $label)
            <a href="{{ route('customer.orders.index', array_filter(['filter' => $value])) }}" @class(['rounded-full px-4 py-1.5 text-sm', 'bg-blush-700 text-white' => request('filter', '') === $value, 'bg-white text-ink-600 shadow-card' => request('filter', '') !== $value])>{{ $label }}</a>
        @endforeach
    </div>
    <div class="card">
        @forelse($orders as $order)
            <a href="{{ route('customer.orders.show', $order) }}" class="flex flex-wrap items-center justify-between gap-3 border-b border-beige-100 p-5 last:border-0 hover:bg-cream-50">
                <div><p class="font-medium">{{ $order->order_number }}</p><p class="text-xs text-ink-400">{{ $order->order_date->format('d M Y') }} · {{ $order->items_count }} {{ Str::plural('garment', $order->items_count) }}</p></div>
                <div class="text-right"><p class="font-display text-xl font-semibold">@money($order->total)</p>@if($order->balance > 0)<p class="text-xs text-rose-600">Due @money($order->balance)</p>@endif</div>
                <x-status-badge :status="$order->status" />
            </a>
        @empty
            <x-empty-state icon="shopping-bag" title="No orders found" message="Orders placed at the boutique will appear here." />
        @endforelse
        @if($orders->hasPages())<div class="border-t border-beige-100 p-4">{{ $orders->links() }}</div>@endif
    </div>
@endsection
