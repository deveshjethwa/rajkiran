@extends('layouts.admin')
@section('title', $customer->name)

@section('content')
    <x-page-header :title="$customer->name" :subtitle="$customer->customer_code.' · Customer since '.$customer->created_at->format('M Y')" :back="route('admin.customers.index')">
        <a href="{{ \App\Support\WhatsAppLink::make($customer->whatsappNumber()) }}" target="_blank" rel="noopener" class="btn btn-whatsapp"><x-icon name="message-circle" /> WhatsApp</a>
        <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-outline"><x-icon name="pencil" /> Edit</a>
        @if(auth()->user()->hasPermission('orders'))<a href="{{ route('admin.orders.create', ['customer' => $customer->id]) }}" class="btn btn-primary"><x-icon name="plus" /> New Order</a>@endif
    </x-page-header>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6">
            <div class="card p-6">
                <div class="flex items-center gap-4">
                    <span class="flex h-16 w-16 items-center justify-center rounded-full bg-gradient-to-br from-blush-600 to-blush-800 font-display text-3xl text-gold-100">{{ mb_substr($customer->name, 0, 1) }}</span>
                    <div><p class="font-display text-2xl font-semibold">{{ $customer->name }}</p><p class="font-mono text-xs text-ink-400">{{ $customer->customer_code }}</p>
                        @unless($customer->is_active)<x-badge color="stone">Inactive</x-badge>@endunless</div>
                </div>
                <dl class="mt-6 space-y-3 text-sm">
                    <div class="flex gap-3"><x-icon name="phone" class="mt-0.5 text-ink-400" /><a href="tel:{{ $customer->phone }}">{{ $customer->phone }}</a></div>
                    @if($customer->whatsapp)<div class="flex gap-3"><x-icon name="message-circle" class="mt-0.5 text-ink-400" />{{ $customer->whatsapp }}</div>@endif
                    @if($customer->email)<div class="flex gap-3"><x-icon name="mail" class="mt-0.5 text-ink-400" />{{ $customer->email }}</div>@endif
                    @if($customer->address || $customer->city)<div class="flex gap-3"><x-icon name="map-pin" class="mt-0.5 text-ink-400" />{{ collect([$customer->address, $customer->city, $customer->pincode])->filter()->implode(', ') }}</div>@endif
                    @if($customer->birthday)<div class="flex gap-3"><x-icon name="gift" class="mt-0.5 text-ink-400" />Birthday: {{ $customer->birthday->format('d M') }}</div>@endif
                    @if($customer->anniversary)<div class="flex gap-3"><x-icon name="heart" class="mt-0.5 text-ink-400" />Anniversary: {{ $customer->anniversary->format('d M') }}</div>@endif
                </dl>
                @if($customer->notes)<div class="mt-5 rounded-xl bg-cream-100 p-4 text-sm text-ink-600"><p class="label">Notes</p>{!! nl2br(e($customer->notes)) !!}</div>@endif
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div class="card p-4 text-center"><p class="font-display text-2xl font-semibold">{{ $summary['orders'] }}</p><p class="text-[11px] uppercase tracking-widest text-ink-400">Orders</p></div>
                <div class="card p-4 text-center"><p class="font-display text-xl font-semibold text-emerald-700">@money($summary['spent'])</p><p class="text-[11px] uppercase tracking-widest text-ink-400">Paid</p></div>
                <div class="card p-4 text-center"><p class="font-display text-xl font-semibold {{ $summary['outstanding'] > 0 ? 'text-rose-600' : '' }}">@money($summary['outstanding'])</p><p class="text-[11px] uppercase tracking-widest text-ink-400">Due</p></div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Portal login</h2>@if($customer->user)<x-badge color="emerald">Active</x-badge>@endif</div>
                <form method="POST" action="{{ route('admin.customers.portal', $customer) }}" class="card-body space-y-4">
                    @csrf
                    <p class="text-sm text-ink-500">{{ $customer->user ? 'Customer can sign in to track orders. Update the email or set a new password below.' : 'Give this customer a login to track orders, measurements and invoices online.' }}</p>
                    <x-input name="email" type="email" label="Login email" :value="$customer->user?->email ?? $customer->email" required />
                    <x-input name="password" type="text" label="{{ $customer->user ? 'New password' : 'Password' }}" required autocomplete="off" :value="\Illuminate\Support\Str::password(10, symbols: false)" />
                    <button class="btn btn-outline w-full"><x-icon name="key-round" /> {{ $customer->user ? 'Update login' : 'Create login' }}</button>
                </form>
            </div>

            @if(auth()->user()->isAdmin())
                <x-delete-button :url="route('admin.customers.destroy', $customer)" label="Delete customer" confirm="Customers with orders cannot be deleted. This cannot be undone." />
            @endif
        </div>

        <div class="xl:col-span-2" x-data="{ tab: location.hash.replace('#', '') || 'orders' }">
            <div class="mb-4 flex gap-1 overflow-x-auto rounded-full bg-white p-1 shadow-card">
                @foreach(['orders' => 'Orders', 'measurements' => 'Measurements', 'appointments' => 'Appointments', 'payments' => 'Payments', 'invoices' => 'Invoices'] as $key => $label)
                    <button type="button" @click="tab = '{{ $key }}'; history.replaceState(null, '', '#{{ $key }}')" class="shrink-0 rounded-full px-4 py-2 text-sm transition" :class="tab === '{{ $key }}' ? 'bg-blush-700 text-white shadow' : 'text-ink-600 hover:bg-cream-100'">{{ $label }}</button>
                @endforeach
            </div>

            <div class="card" x-show="tab === 'orders'">
                @if($customer->orders->isNotEmpty())
                    <div class="table-wrap"><table class="table">
                        <thead><tr><th>Order</th><th>Date</th><th>Status</th><th>Delivery</th><th class="text-right">Total</th><th class="text-right">Balance</th></tr></thead>
                        <tbody>
                            @foreach($customer->orders as $order)
                                <tr class="cursor-pointer" onclick="location.href='{{ route('admin.orders.show', $order) }}'">
                                    <td class="font-medium">{{ $order->order_number }}</td>
                                    <td>{{ $order->order_date->format('d M Y') }}</td>
                                    <td><x-status-badge :status="$order->status" /></td>
                                    <td class="{{ $order->isOverdue() ? 'text-rose-600' : '' }}">{{ $order->delivery_date?->format('d M Y') ?? '—' }}</td>
                                    <td class="text-right">@money($order->total)</td>
                                    <td class="text-right {{ $order->balance > 0 ? 'text-rose-600 font-medium' : 'text-ink-400' }}">@money($order->balance)</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table></div>
                @else
                    <x-empty-state icon="shopping-bag" title="No orders yet"><a href="{{ route('admin.orders.create', ['customer' => $customer->id]) }}" class="btn btn-primary btn-sm">Create order</a></x-empty-state>
                @endif
            </div>

            <div class="card" x-show="tab === 'measurements'" x-cloak>
                <div class="card-header"><h2 class="card-title">Measurement history</h2>
                    @if(auth()->user()->hasPermission('measurements'))<a href="{{ route('admin.measurements.create', $customer) }}" class="btn btn-primary btn-sm"><x-icon name="plus" /> Take measurements</a>@endif
                </div>
                @forelse($customer->measurements->groupBy('garment_type') as $garment => $records)
                    <div class="border-b border-beige-100 px-5 py-4 last:border-0">
                        <p class="mb-2 flex items-center gap-2 font-display text-lg font-semibold"><x-icon name="ruler" class="text-gold-500" /> {{ $garment }} <span class="text-xs font-normal text-ink-400">({{ $records->count() }} records)</span></p>
                        <div class="space-y-2">
                            @foreach($records as $index => $m)
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-cream-50 px-4 py-2.5">
                                    <div><a href="{{ route('admin.measurements.show', $m) }}" class="font-medium hover:text-blush-700">{{ $m->title }}</a> @if($index === 0)<x-badge color="emerald">Latest</x-badge>@endif
                                        <p class="text-xs text-ink-400">{{ $m->measured_on->format('d M Y') }} · {{ count($m->values) }} fields · {{ $m->unit === 'cm' ? 'cm' : 'inches' }} @if($m->takenBy) · by {{ $m->takenBy->name }}@endif</p></div>
                                    <div class="flex gap-1">
                                        <a href="{{ route('admin.measurements.show', $m) }}" class="btn-icon" title="View & compare"><x-icon name="eye" /></a>
                                        <a href="{{ route('admin.measurements.pdf', $m) }}" target="_blank" class="btn-icon" title="Print"><x-icon name="printer" /></a>
                                        <a href="{{ route('admin.measurements.create', [$customer, 'from' => $m->id]) }}" class="btn-icon" title="New version from this"><x-icon name="copy" /></a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="ruler" title="No measurements recorded" message="Measurements are saved as history and never overwritten." />
                @endforelse
            </div>

            <div class="card" x-show="tab === 'appointments'" x-cloak>
                <div class="card-header"><h2 class="card-title">Appointments</h2><a href="{{ route('admin.appointments.create', ['customer' => $customer->id]) }}" class="btn btn-outline btn-sm"><x-icon name="calendar-plus" /> Book</a></div>
                @forelse($customer->appointments as $appointment)
                    <a href="{{ route('admin.appointments.show', $appointment) }}" class="flex items-center justify-between border-b border-beige-100 px-5 py-3 last:border-0 hover:bg-cream-50">
                        <div><p class="font-medium">{{ $appointment->purpose }}</p><p class="text-xs text-ink-400">{{ $appointment->appointment_date->format('D, d M Y') }} at {{ $appointment->timeLabel() }}</p></div>
                        <x-badge :color="$appointment->status->color()">{{ $appointment->status->label() }}</x-badge>
                    </a>
                @empty
                    <x-empty-state icon="calendar-days" title="No appointments" />
                @endforelse
            </div>

            <div class="card" x-show="tab === 'payments'" x-cloak>
                @if($customer->payments->isNotEmpty())
                    <div class="table-wrap"><table class="table">
                        <thead><tr><th>Receipt</th><th>Date</th><th>Order</th><th>Method</th><th class="text-right">Amount</th><th></th></tr></thead>
                        <tbody>
                            @foreach($customer->payments as $payment)
                                <tr><td class="font-medium">{{ $payment->receipt_number }}</td><td>{{ $payment->paid_on->format('d M Y') }}</td><td>{{ $payment->order?->order_number }}</td><td>{{ $payment->method->label() }}</td><td class="text-right font-medium text-emerald-700">@money($payment->amount)</td>
                                    <td class="text-right"><a href="{{ route('admin.payments.receipt', $payment) }}" target="_blank" class="btn-icon"><x-icon name="printer" /></a></td></tr>
                            @endforeach
                        </tbody>
                    </table></div>
                @else
                    <x-empty-state icon="wallet" title="No payments yet" />
                @endif
            </div>

            <div class="card" x-show="tab === 'invoices'" x-cloak>
                @if($customer->invoices->isNotEmpty())
                    <div class="table-wrap"><table class="table">
                        <thead><tr><th>Invoice</th><th>Date</th><th>Order</th><th class="text-right">Total</th><th class="text-right">Balance</th><th></th></tr></thead>
                        <tbody>
                            @foreach($customer->invoices as $invoice)
                                <tr><td class="font-medium">{{ $invoice->invoice_number }} @if($invoice->is_cancelled)<x-badge color="rose">Cancelled</x-badge>@endif</td><td>{{ $invoice->invoice_date->format('d M Y') }}</td><td>{{ $invoice->order?->order_number }}</td><td class="text-right">@money($invoice->grand_total)</td><td class="text-right">@money($invoice->order?->balance)</td>
                                    <td class="text-right whitespace-nowrap"><a href="{{ route('admin.invoices.show', $invoice) }}" class="btn-icon"><x-icon name="eye" /></a><a href="{{ route('admin.invoices.pdf', [$invoice, 'download' => 1]) }}" class="btn-icon"><x-icon name="download" /></a></td></tr>
                            @endforeach
                        </tbody>
                    </table></div>
                @else
                    <x-empty-state icon="receipt" title="No invoices yet" />
                @endif
            </div>
        </div>
    </div>
@endsection
