@extends('layouts.portal')
@section('title', 'My Orders')

@section('content')
    <x-page-header title="Assigned Orders" />
    <div class="mb-4 flex flex-wrap items-center gap-2">
        @foreach(['active' => 'Active', 'overdue' => 'Overdue', 'completed' => 'Completed', 'all' => 'All'] as $value => $label)
            <a href="{{ route('staff.orders.index', ['filter' => $value]) }}" @class(['rounded-full px-4 py-1.5 text-sm', 'bg-blush-700 text-white' => $filter === $value, 'bg-white text-ink-600 shadow-card' => $filter !== $value])>{{ $label }}</a>
        @endforeach
        <form class="ml-auto"><input type="hidden" name="filter" value="{{ $filter }}"><input type="search" name="q" value="{{ request('q') }}" class="input" placeholder="Order no. or customer…"></form>
    </div>
    <div class="card">
        @if($orders->isNotEmpty())
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Order</th><th>Customer</th><th>Garments</th><th>Trial</th><th>Delivery</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach($orders as $order)
                        <tr class="cursor-pointer" onclick="location.href='{{ route('staff.orders.show', $order) }}'">
                            <td class="font-medium"><a href="{{ route('staff.orders.show', $order) }}">{{ $order->order_number }}</a> @if($order->priority === 'urgent')<x-badge color="rose">Urgent</x-badge>@endif</td>
                            <td>{{ $order->customer?->name }}</td>
                            <td class="text-sm text-ink-500">{{ $order->items->pluck('garment_name')->implode(', ') }}</td>
                            <td>{{ $order->trial_date?->format('d M') ?? '—' }}</td>
                            <td class="{{ $order->isOverdue() ? 'font-medium text-rose-600' : '' }}">{{ $order->delivery_date?->format('d M') ?? '—' }}</td>
                            <td><x-status-badge :status="$order->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            @if($orders->hasPages())<div class="border-t border-beige-100 p-4">{{ $orders->links() }}</div>@endif
        @else
            <x-empty-state icon="clipboard-list" title="No orders here" />
        @endif
    </div>
@endsection
