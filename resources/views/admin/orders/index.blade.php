@extends('layouts.admin')
@section('title', 'Orders')

@section('content')
    <x-page-header title="Orders" :subtitle="number_format($orders->total()).' orders'">
        <a href="{{ route('admin.orders.create') }}" class="btn btn-primary"><x-icon name="plus" /> New Order</a>
    </x-page-header>

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach(['' => 'All', 'open' => 'Open', 'today' => "Today's deliveries ({$counts['today']})", 'overdue' => "Overdue ({$counts['overdue']})", 'unpaid' => 'Balance due'] as $key => $label)
            <a href="{{ route('admin.orders.index', array_filter(['filter' => $key])) }}" @class(['btn btn-sm', 'btn-primary' => request('filter', '') === $key, 'btn-outline' => request('filter', '') !== $key, '!text-rose-600' => $key === 'overdue' && $counts['overdue'] && request('filter') !== 'overdue'])>{{ $label }}</a>
        @endforeach
    </div>

    <div class="card">
        <div class="border-b border-beige-100 p-4">
            <x-search-bar placeholder="Order #, customer name or phone…">
                <input type="hidden" name="filter" value="{{ request('filter') }}">
                <select name="status" class="input w-auto"><option value="">All statuses</option>@foreach(\App\Enums\OrderStatus::options() as $v => $l)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>@endforeach</select>
                <select name="tailor" class="input w-auto"><option value="">All tailors</option>@foreach($tailors as $t)<option value="{{ $t->id }}" @selected(request('tailor') == $t->id)>{{ $t->name }}</option>@endforeach</select>
                <input type="date" name="from" value="{{ request('from') }}" class="input w-auto" title="From">
                <input type="date" name="to" value="{{ request('to') }}" class="input w-auto" title="To">
            </x-search-bar>
        </div>
        @if($orders->isNotEmpty())
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Order</th><th>Customer</th><th>Status</th><th>Tailor</th><th><a href="{{ request()->fullUrlWithQuery(['sort' => request('sort') === 'delivery' ? null : 'delivery']) }}" class="hover:text-blush-700">Delivery {{ request('sort') === 'delivery' ? '↓' : '' }}</a></th><th class="text-right">Total</th><th class="text-right">Balance</th><th></th></tr></thead>
                <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td><a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-ink-900 hover:text-blush-700">{{ $order->order_number }}</a>
                                <p class="text-xs text-ink-400">{{ $order->order_date->format('d M Y') }} · {{ $order->items_count }} item(s) @if($order->priority === 'urgent')<span class="font-medium text-rose-600">· URGENT</span>@endif</p></td>
                            <td><p>{{ $order->customer?->name }}</p><p class="text-xs text-ink-400">{{ $order->customer?->phone }}</p></td>
                            <td><x-status-badge :status="$order->status" /></td>
                            <td class="text-ink-500">{{ $order->tailor?->name ?? '—' }}</td>
                            <td class="{{ $order->isOverdue() ? 'font-medium text-rose-600' : '' }}">{{ $order->delivery_date?->format('d M Y') ?? '—' }} @if($order->isOverdue())<x-icon name="triangle-alert" class="inline h-3.5 w-3.5" />@endif</td>
                            <td class="text-right">@money($order->total)</td>
                            <td class="text-right {{ $order->balance > 0 ? 'font-medium text-rose-600' : 'text-emerald-600' }}">{{ $order->balance > 0 ? \App\Support\Money::format($order->balance) : 'Paid' }}</td>
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ route('admin.orders.receipt', $order) }}" target="_blank" class="btn-icon" title="Print"><x-icon name="printer" /></a>
                                <a href="{{ route('admin.orders.show', $order) }}" class="btn-icon" title="View"><x-icon name="eye" /></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="border-t border-beige-100 p-4">{{ $orders->links() }}</div>
        @else
            <x-empty-state icon="shopping-bag" title="No orders found" :message="request()->hasAny(['q', 'status', 'filter']) ? 'Try changing the filters.' : 'Create your first tailoring order.'">
                <a href="{{ route('admin.orders.create') }}" class="btn btn-primary"><x-icon name="plus" /> New Order</a>
            </x-empty-state>
        @endif
    </div>
@endsection
