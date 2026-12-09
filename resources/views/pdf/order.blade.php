@extends('pdf._layout', ['docTitle' => 'Order Receipt'])

@section('meta')
    <strong>{{ $order->order_number }}</strong><br>
    Order date: {{ $order->order_date->format('d M Y') }}<br>
    @if($order->trial_date)Trial: {{ $order->trial_date->format('d M Y') }}<br>@endif
    @if($order->delivery_date)<strong>Delivery: {{ $order->delivery_date->format('d M Y') }}</strong><br>@endif
    <span class="badge">{{ $order->status->label() }}</span>
@endsection

@section('body')
    @include('pdf._customer', ['customer' => $order->customer])
    @include('pdf._items')
    @foreach($order->items->filter(fn ($i) => $i->instructions) as $item)
        <p class="small"><strong>{{ $item->garment_name }}:</strong> {{ $item->instructions }}</p>
    @endforeach
    @if($order->special_instructions)<p class="small"><strong>Special instructions:</strong> {{ $order->special_instructions }}</p>@endif
    @include('pdf._totals', ['doc' => $order, 'grand' => $order->total])
    <p class="small" style="margin-top: 16px;">Please bring this receipt when collecting your order. Track your order online at {{ route('customer.orders.index') }}</p>
@endsection
