@extends('layouts.portal')
@section('title', $order->order_number)

@section('content')
    @php $open = $order->status->isOpen(); @endphp
    <x-page-header :title="'Order '.$order->order_number" :subtitle="$order->customer?->name.' · '.$order->customer?->customer_code" :back="route('staff.orders.index')" />

    <div class="card mb-6 p-5">
        <div class="mb-5 flex flex-wrap items-center gap-3">
            <x-status-badge :status="$order->status" class="!text-xs" />
            @if($order->priority === 'urgent')<x-badge color="rose">Urgent</x-badge>@endif
            @if($order->isOverdue())<x-badge color="rose">Overdue</x-badge>@endif
            <span class="ml-auto text-sm"><span class="text-ink-400">Trial</span> {{ $order->trial_date?->format('d M Y') ?? '—' }} · <span class="text-ink-400">Delivery</span> {{ $order->delivery_date?->format('d M Y') ?? '—' }}</span>
        </div>
        @include('partials.order-tracker')
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            @foreach($order->items as $item)
                <div class="card">
                    <div class="card-header"><h2 class="card-title">{{ $item->garment_name }} <span class="text-base font-normal text-ink-400">× {{ $item->quantity }}</span></h2><span class="text-xs text-ink-400">{{ $item->category?->name }}</span></div>
                    <div class="card-body space-y-4">
                        @if($item->fabric_details || $item->fabric_color)<p class="text-sm"><span class="text-ink-400">Fabric:</span> {{ collect([$item->fabric_details, $item->fabric_color])->filter()->implode(', ') }} ({{ $item->fabric_by_customer ? 'provided by customer' : 'boutique' }})</p>@endif
                        @if($item->instructions)<p class="rounded-lg bg-gold-100/40 px-3 py-2 text-sm">{{ $item->instructions }}</p>@endif
                        @if($item->design)
                            <div><p class="label">Design: {{ $item->design->title }}</p><div class="flex flex-wrap gap-2">@foreach($item->design->images as $img)<a href="{{ $img->url() }}" target="_blank"><img src="{{ $img->url() }}" class="h-24 w-20 rounded-lg object-cover" alt=""></a>@endforeach</div></div>
                        @endif
                        @if($item->measurement)
                            <div>
                                <div class="mb-2 flex items-center justify-between"><p class="label !mb-0">{{ $item->measurement->title }} ({{ $item->measurement->unit }})</p><a href="{{ route('staff.measurements.pdf', $item->measurement) }}" target="_blank" class="btn btn-outline btn-sm"><x-icon name="printer" /> Print</a></div>
                                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                                    @foreach($item->measurement->values as $v)
                                        <div class="rounded-lg bg-cream-100 px-3 py-2"><p class="text-[11px] text-ink-400">{{ $v['label'] }}</p><p class="font-semibold">{{ $v['value'] ?? '—' }}</p></div>
                                    @endforeach
                                </div>
                                @if($item->measurement->notes)<p class="mt-2 text-xs text-ink-500">{{ $item->measurement->notes }}</p>@endif
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
            @if($order->special_instructions)<div class="card p-5 text-sm"><p class="label">Special instructions</p>{!! nl2br(e($order->special_instructions)) !!}</div>@endif
            @if($order->images->isNotEmpty())
                <div class="card"><div class="card-header"><h2 class="card-title">Reference images</h2></div>
                    <div class="card-body grid grid-cols-3 gap-3 sm:grid-cols-5">@foreach($order->images as $image)<a href="{{ $image->url() }}" target="_blank"><img src="{{ $image->url() }}" class="aspect-square w-full rounded-xl object-cover" alt=""></a>@endforeach</div>
                </div>
            @endif
        </div>

        <div class="space-y-6">
            @if($open)
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Update status</h2></div>
                    <form method="POST" action="{{ route('staff.orders.status', $order) }}" data-ajax class="card-body space-y-3">
                        @csrf @method('PATCH')
                        <select name="status" class="input">@foreach($statuses as $s)<option value="{{ $s->value }}" @selected($order->status === $s)>{{ $s->label() }}</option>@endforeach</select>
                        <input name="note" class="input" placeholder="Note (optional)">
                        <button class="btn btn-primary w-full">Update</button>
                    </form>
                </div>
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Work note</h2></div>
                    <form method="POST" action="{{ route('staff.orders.notes', $order) }}" data-ajax class="card-body space-y-3" x-data="{ p: {{ $order->progress }} }">
                        @csrf
                        <textarea name="note" rows="2" class="input" required placeholder="e.g. Blouse cutting done, sleeves pending"></textarea>
                        <label class="label">Progress <span x-text="p + '%'"></span></label>
                        <input type="range" name="progress" min="0" max="100" step="5" x-model="p" class="w-full accent-blush-700">
                        <button class="btn btn-dark w-full">Save note</button>
                    </form>
                </div>
            @else
                <div class="card p-5 text-sm text-ink-500">This order is {{ strtolower($order->status->label()) }} and can no longer be updated.</div>
            @endif
            <div class="card">
                <div class="card-header"><h2 class="card-title">Activity</h2></div>
                <ol class="space-y-3 p-5 text-sm">
                    @foreach($order->activities as $activity)
                        <li><p>{{ $activity->description }} @if($activity->progress !== null)<span class="text-gold-600">({{ $activity->progress }}%)</span>@endif</p><p class="text-xs text-ink-400">{{ $activity->user?->name ?? 'System' }} · {{ $activity->created_at->format('d M, g:i A') }}</p></li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
@endsection
