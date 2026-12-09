@extends('layouts.portal')
@section('title', 'My Payments')

@section('content')
    <x-page-header title="Payments" />
    @if($outstanding->isNotEmpty())
        <div class="card mb-6 border-rose-100">
            <div class="card-header"><h2 class="card-title">Balance due</h2><span class="font-display text-2xl font-semibold text-rose-600">@money($outstanding->sum('balance'))</span></div>
            @foreach($outstanding as $order)
                <a href="{{ route('customer.orders.show', $order) }}" class="flex justify-between border-b border-beige-100 px-5 py-3 text-sm last:border-0 hover:bg-cream-50"><span>{{ $order->order_number }}</span><span class="font-medium text-rose-600">@money($order->balance)</span></a>
            @endforeach
        </div>
    @endif
    <div class="card">
        @if($payments->isNotEmpty())
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Receipt</th><th>Date</th><th>Order</th><th>Method</th><th class="text-right">Amount</th><th></th></tr></thead>
                <tbody>
                    @foreach($payments as $payment)
                        <tr>
                            <td class="font-medium">{{ $payment->receipt_number }}</td>
                            <td>{{ $payment->paid_on->format('d M Y') }}</td>
                            <td>{{ $payment->order?->order_number }}</td>
                            <td>{{ $payment->method->label() }}</td>
                            <td class="text-right font-medium">@money($payment->amount)</td>
                            <td class="text-right"><a href="{{ route('customer.payments.receipt', $payment) }}" class="btn-icon" title="Download receipt"><x-icon name="download" /></a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            @if($payments->hasPages())<div class="border-t border-beige-100 p-4">{{ $payments->links() }}</div>@endif
        @else
            <x-empty-state icon="wallet" title="No payments yet" />
        @endif
    </div>
@endsection
