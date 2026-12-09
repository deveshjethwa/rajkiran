@extends('pdf._layout', ['docTitle' => 'Payment Receipt'])

@section('meta')
    <strong>{{ $payment->receipt_number }}</strong><br>
    Date: {{ $payment->paid_on->format('d M Y') }}
@endsection

@section('body')
    @include('pdf._customer', ['customer' => $payment->customer])
    <table class="grid">
        <tbody>
            <tr><td style="width: 35%">Order</td><td>{{ $payment->order?->order_number }}</td></tr>
            <tr><td>Payment method</td><td>{{ $payment->method->label() }}@if($payment->reference) (Ref: {{ $payment->reference }})@endif</td></tr>
            @if($payment->is_advance)<tr><td>Type</td><td>Advance payment</td></tr>@endif
            <tr><td><strong>Amount received</strong></td><td><strong style="font-size: 14px;">{{ \App\Support\Money::format($payment->amount) }}</strong><br><span class="small muted">{{ \App\Support\Money::inWords($payment->amount) }}</span></td></tr>
            @if($payment->order)
                <tr><td>Order total</td><td>{{ \App\Support\Money::format($payment->order->total) }}</td></tr>
                <tr><td>Total paid to date</td><td>{{ \App\Support\Money::format($payment->order->paid_amount) }}</td></tr>
                <tr><td>Balance due</td><td>{{ \App\Support\Money::format($payment->order->balance) }}</td></tr>
            @endif
            @if($payment->notes)<tr><td>Notes</td><td>{{ $payment->notes }}</td></tr>@endif
        </tbody>
    </table>
    <table style="margin-top: 36px;"><tr><td class="small muted">@if($payment->receiver)Received by {{ $payment->receiver->name }}@endif</td><td class="r" style="width: 40%;"><div style="border-top: 1px solid #2b2326; padding-top: 4px;">For {{ $settings->shopName() }}</div></td></tr></table>
@endsection
