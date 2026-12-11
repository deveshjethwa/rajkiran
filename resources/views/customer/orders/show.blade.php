@extends('layouts.portal')
@section('title', $order->order_number)

@section('content')
    <x-page-header :title="'Order '.$order->order_number" :subtitle="'Placed on '.$order->order_date->format('d M Y')" :back="route('customer.orders.index')">
        @if($order->invoice && ! $order->invoice->is_cancelled)<a href="{{ route('customer.invoices.pdf', $order->invoice) }}" class="btn btn-outline"><x-icon name="download" /> Invoice</a>@endif
    </x-page-header>

    <div class="card mb-6 p-5">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <x-status-badge :status="$order->status" class="!text-xs" />
            <div class="flex flex-1 items-center gap-3 sm:max-w-xs"><div class="h-2 flex-1 overflow-hidden rounded-full bg-beige-100"><div class="h-full rounded-full bg-gradient-to-r from-blush-500 to-gold-400" style="width: {{ $order->progress }}%"></div></div><span class="text-sm font-medium">{{ $order->progress }}%</span></div>
        </div>
        @include('partials.order-tracker')
        <div class="mt-5 grid gap-3 text-sm sm:grid-cols-3">
            <p><span class="text-ink-400">Trial:</span> {{ $order->trial_date?->format('D, d M Y') ?? 'To be scheduled' }}</p>
            <p><span class="text-ink-400">Delivery:</span> {{ $order->delivery_date?->format('D, d M Y') ?? 'To be confirmed' }}</p>
            @if($order->delivered_at)<p><span class="text-ink-400">Delivered:</span> {{ $order->delivered_at->format('d M Y') }}</p>@endif
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Garments</h2></div>
                @foreach($order->items as $item)
                    <div class="flex gap-4 border-b border-beige-100 p-5 last:border-0">
                        <x-image :src="$item->design?->coverImage?->url()" :alt="$item->garment_name" :art="$item->garment_name" class="h-20 w-16 shrink-0 rounded-xl" />
                        <div class="min-w-0 flex-1">
                            <div class="flex justify-between gap-2"><p class="font-display text-xl font-semibold">{{ $item->garment_name }} <span class="text-base font-normal text-ink-400">× {{ $item->quantity }}</span></p><p class="font-semibold">@money($item->line_total)</p></div>
                            <p class="text-xs text-ink-400">{{ collect([$item->category?->name, $item->design ? 'Design: '.$item->design->title : null, $item->fabric_details])->filter()->implode(' · ') }}</p>
                            @if($item->instructions)<p class="mt-2 text-sm text-ink-600">{{ $item->instructions }}</p>@endif
                            @if($item->measurement)<a href="{{ route('customer.measurements.show', $item->measurement) }}" class="mt-2 inline-flex items-center gap-1 text-xs font-medium text-blush-700 hover:underline"><x-icon name="ruler" class="h-3.5 w-3.5" /> {{ $item->measurement->title }}</a>@endif
                        </div>
                    </div>
                @endforeach
            </div>
            @if($order->images->isNotEmpty())
                <div class="card"><div class="card-header"><h2 class="card-title">Reference images</h2></div>
                    <div class="card-body grid grid-cols-3 gap-3 sm:grid-cols-5">@foreach($order->images as $image)<a href="{{ $image->url() }}" target="_blank"><img src="{{ $image->url() }}" class="aspect-square w-full rounded-xl object-cover" alt=""></a>@endforeach</div>
                </div>
            @endif
            <div class="card">
                <div class="card-header"><h2 class="card-title">Status history</h2></div>
                <ol class="space-y-3 p-5 text-sm">
                    @foreach($order->activities->sortByDesc('created_at') as $activity)
                        <li class="flex gap-3"><x-icon name="circle-check" class="mt-0.5 h-4 w-4 text-blush-600" /><div><p>{{ $activity->description }}</p><p class="text-xs text-ink-400">{{ $activity->created_at->format('d M Y, g:i A') }}</p></div></li>
                    @endforeach
                </ol>
            </div>
        </div>
        <div class="space-y-6">
            <div class="card p-5 text-sm">
                <dl class="space-y-2.5">
                    <div class="flex justify-between"><dt class="text-ink-500">Garments</dt><dd>@money($order->items_total)</dd></div>
                    @if($order->additional_charges > 0)<div class="flex justify-between"><dt class="text-ink-500">Additional</dt><dd>@money($order->additional_charges)</dd></div>@endif
                    @if($order->discount_amount > 0)<div class="flex justify-between"><dt class="text-ink-500">Discount</dt><dd class="text-emerald-700">-@money($order->discount_amount)</dd></div>@endif
                    @if($order->cgst_amount > 0)<div class="flex justify-between"><dt class="text-ink-500">CGST {{ (float) $order->cgst_rate }}%</dt><dd>@money($order->cgst_amount)</dd></div><div class="flex justify-between"><dt class="text-ink-500">SGST {{ (float) $order->sgst_rate }}%</dt><dd>@money($order->sgst_amount)</dd></div>@endif
                    @if($order->igst_amount > 0)<div class="flex justify-between"><dt class="text-ink-500">IGST {{ (float) $order->igst_rate }}%</dt><dd>@money($order->igst_amount)</dd></div>@endif
                    <div class="flex justify-between border-t border-beige-100 pt-2.5 font-display text-2xl font-semibold"><dt>Total</dt><dd>@money($order->total)</dd></div>
                    <div class="flex justify-between text-emerald-700"><dt>Paid</dt><dd>@money($order->paid_amount)</dd></div>
                    <div class="flex justify-between font-medium {{ $order->balance > 0 ? 'text-rose-600' : 'text-emerald-700' }}"><dt>Balance</dt><dd>@money($order->balance)</dd></div>
                </dl>
            </div>
            <div class="card">
                <div class="card-header"><h2 class="card-title">Payments</h2></div>
                @forelse($order->payments as $payment)
                    <div class="flex items-center justify-between border-b border-beige-100 px-5 py-3 text-sm last:border-0">
                        <div><p class="font-medium">@money($payment->amount)</p><p class="text-xs text-ink-400">{{ $payment->paid_on->format('d M Y') }} · {{ $payment->method->label() }}</p></div>
                        <a href="{{ route('customer.payments.receipt', $payment) }}" class="btn-icon" title="Download receipt"><x-icon name="download" /></a>
                    </div>
                @empty
                    <p class="px-5 py-6 text-center text-sm text-ink-400">No payments yet.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
