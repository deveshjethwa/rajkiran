@extends('layouts.admin')
@section('title', 'Payments')

@section('content')
    <x-page-header title="Payments" subtitle="All payments received against orders." />
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="border-b border-beige-100 p-4">
                <x-search-bar placeholder="Receipt #, order # or customer…">
                    <select name="method" class="input w-auto"><option value="">All methods</option>@foreach($methods as $v => $l)<option value="{{ $v }}" @selected(request('method') === $v)>{{ $l }}</option>@endforeach</select>
                    <input type="date" name="from" value="{{ request('from') }}" class="input w-auto">
                    <input type="date" name="to" value="{{ request('to') }}" class="input w-auto">
                </x-search-bar>
            </div>
            <div class="flex items-center justify-between bg-emerald-50/60 px-5 py-3 text-sm"><span class="text-ink-500">Total for current filter</span><span class="font-display text-2xl font-semibold text-emerald-700">@money($total)</span></div>
            @if($payments->isNotEmpty())
                <div class="table-wrap"><table class="table">
                    <thead><tr><th>Receipt</th><th>Date</th><th>Customer</th><th>Order</th><th>Method</th><th class="text-right">Amount</th><th></th></tr></thead>
                    <tbody>
                        @foreach($payments as $payment)
                            <tr>
                                <td class="font-medium">{{ $payment->receipt_number }} @if($payment->is_advance)<x-badge color="gold">Adv</x-badge>@endif</td>
                                <td>{{ $payment->paid_on->format('d M Y') }}</td>
                                <td>{{ $payment->customer?->name }}</td>
                                <td>@if($payment->order)<a href="{{ route('admin.orders.show', $payment->order) }}" class="text-blush-700 hover:underline">{{ $payment->order->order_number }}</a>@endif</td>
                                <td>{{ $payment->method->label() }}<p class="text-xs text-ink-400">{{ $payment->reference }}</p></td>
                                <td class="text-right font-medium text-emerald-700">@money($payment->amount)</td>
                                <td class="text-right"><a href="{{ route('admin.payments.receipt', $payment) }}" target="_blank" class="btn-icon"><x-icon name="printer" /></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
                <div class="border-t border-beige-100 p-4">{{ $payments->links() }}</div>
            @else
                <x-empty-state icon="wallet" title="No payments found" />
            @endif
        </div>
        <div class="card self-start">
            <div class="card-header"><h2 class="card-title">Outstanding balances</h2><a href="{{ route('admin.reports.index', ['type' => 'outstanding']) }}" class="text-sm text-blush-700 hover:underline">Report</a></div>
            @forelse($outstanding as $order)
                <a href="{{ route('admin.orders.show', $order) }}" class="flex items-center justify-between border-b border-beige-100 px-5 py-3 last:border-0 hover:bg-cream-50">
                    <span><span class="block font-medium">{{ $order->customer?->name }}</span><span class="text-xs text-ink-400">{{ $order->order_number }} · {{ $order->status->label() }}</span></span>
                    <span class="font-medium text-rose-600">@money($order->balance)</span>
                </a>
            @empty
                <x-empty-state icon="circle-check" title="All settled" class="py-8" />
            @endforelse
        </div>
    </div>
@endsection
