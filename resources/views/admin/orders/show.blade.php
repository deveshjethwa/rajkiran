@extends('layouts.admin')
@section('title', $order->order_number)

@section('content')
    @php $u = auth()->user(); $closed = ! $order->status->isOpen(); @endphp
    <x-page-header :title="'Order '.$order->order_number" :subtitle="'Placed '.$order->order_date->format('d M Y').($order->creator ? ' by '.$order->creator->name : '')" :back="route('admin.orders.index')">
        <a href="{{ route('admin.orders.receipt', $order) }}" target="_blank" class="btn btn-outline"><x-icon name="printer" /> Print</a>
        <a href="{{ route('admin.orders.receipt', [$order, 'download' => 1]) }}" class="btn btn-outline"><x-icon name="download" /> PDF</a>
        @if($order->invoice && $u->hasPermission('payments'))<a href="{{ route('admin.invoices.show', $order->invoice) }}" class="btn btn-outline"><x-icon name="receipt" /> Invoice</a>@endif
        @can('update', $order)<a href="{{ route('admin.orders.edit', $order) }}" class="btn btn-primary"><x-icon name="pencil" /> Edit</a>@endcan
    </x-page-header>

    {{-- Status tracker --}}
    <div class="card mb-6 p-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <x-status-badge :status="$order->status" class="!text-xs" />
                @if($order->priority === 'urgent')<x-badge color="rose">Urgent</x-badge>@endif
                @if($order->isOverdue())<x-badge color="rose">Overdue</x-badge>@endif
            </div>
            <div class="flex flex-1 items-center gap-3 sm:max-w-md">
                <div class="h-2 flex-1 overflow-hidden rounded-full bg-beige-100"><div class="h-full rounded-full bg-gradient-to-r from-blush-500 to-gold-400" style="width: {{ $order->progress }}%"></div></div>
                <span class="text-sm font-medium">{{ $order->progress }}%</span>
            </div>
        </div>
        @unless($order->status === \App\Enums\OrderStatus::Cancelled)
            <ol class="mt-5 grid grid-cols-4 gap-2 text-center text-[11px] sm:grid-cols-7">
                @foreach(\App\Enums\OrderStatus::trackingSteps() as $step)
                    @php $done = $order->status->progress() >= $step->progress(); @endphp
                    <li class="flex flex-col items-center gap-1.5">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full {{ $done ? 'bg-blush-700 text-white' : 'bg-beige-100 text-ink-400' }}">@if($done)<x-icon name="check" class="h-3.5 w-3.5" />@else{{ $loop->iteration }}@endif</span>
                        <span class="{{ $done ? 'text-ink-800' : 'text-ink-400' }}">{{ $step->label() }}</span>
                    </li>
                @endforeach
            </ol>
        @endunless
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            {{-- Items --}}
            <div class="card">
                <div class="card-header"><h2 class="card-title">Garments ({{ $order->items->sum('quantity') }})</h2></div>
                @foreach($order->items as $item)
                    <div class="flex flex-wrap gap-4 border-b border-beige-100 p-5 last:border-0">
                        <x-image :src="$item->design?->coverImage?->url()" :alt="$item->garment_name" class="h-20 w-16 shrink-0 rounded-xl" icon="shirt" />
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p class="font-display text-xl font-semibold">{{ $item->garment_name }} <span class="text-base font-normal text-ink-400">× {{ $item->quantity }}</span></p>
                                    <p class="text-xs text-ink-400">{{ collect([$item->category?->name, $item->service?->name, $item->design ? 'Design: '.$item->design->title : null])->filter()->implode(' · ') }}</p>
                                </div>
                                <p class="font-display text-xl font-semibold">@money($item->line_total)</p>
                            </div>
                            <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-xs text-ink-500">
                                <span>Stitching @money($item->stitching_charge)</span>
                                @if($item->material_charge > 0)<span>Material @money($item->material_charge)</span>@endif
                                @if($item->extra_charge > 0)<span>Extra @money($item->extra_charge)</span>@endif
                                @if($item->fabric_details || $item->fabric_color)<span>Fabric: {{ collect([$item->fabric_details, $item->fabric_color])->filter()->implode(', ') }} ({{ $item->fabric_by_customer ? 'customer' : 'boutique' }})</span>@endif
                            </div>
                            @if($item->instructions)<p class="mt-2 rounded-lg bg-cream-100 px-3 py-2 text-sm">{{ $item->instructions }}</p>@endif
                            @if($item->measurement)
                                <a href="{{ route('admin.measurements.show', $item->measurement) }}" class="mt-2 inline-flex items-center gap-1.5 text-xs font-medium text-blush-700 hover:underline"><x-icon name="ruler" class="h-3.5 w-3.5" /> {{ $item->measurement->title }} ({{ $item->measurement->measured_on->format('d M Y') }})</a>
                            @endif
                        </div>
                    </div>
                @endforeach
                @if($order->special_instructions)<div class="border-t border-beige-100 bg-gold-100/30 p-5 text-sm"><p class="label">Special instructions</p>{!! nl2br(e($order->special_instructions)) !!}</div>@endif
                @if($order->internal_notes)<div class="border-t border-beige-100 p-5 text-sm"><p class="label">Internal notes</p>{!! nl2br(e($order->internal_notes)) !!}</div>@endif
            </div>

            @if($order->images->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Reference images</h2></div>
                    <div class="card-body grid grid-cols-3 gap-3 sm:grid-cols-5">
                        @foreach($order->images as $image)<a href="{{ $image->url() }}" target="_blank"><img src="{{ $image->url() }}" class="aspect-square w-full rounded-xl object-cover" alt=""></a>@endforeach
                    </div>
                </div>
            @endif

            {{-- Payments --}}
            <div class="card">
                <div class="card-header"><h2 class="card-title">Payments</h2>
                    <div class="flex gap-2">
                        @if($order->balance > 0 && $u->hasPermission('payments'))
                            <form method="POST" action="{{ route('admin.payments.reminder', $order) }}" data-ajax data-confirm="Send a payment reminder of {{ \App\Support\Money::format($order->balance) }} to {{ $order->customer?->name }} on WhatsApp?" data-confirm-danger="false" data-confirm-action="Send reminder">@csrf<button class="btn btn-outline btn-sm"><x-icon name="bell" /> Remind</button></form>
                        @endif
                        @if($order->balance > 0 && $order->status !== \App\Enums\OrderStatus::Cancelled)
                            @can('create', \App\Models\Payment::class)<button type="button" class="btn btn-primary btn-sm" @click="$dispatch('open-modal', 'payment')"><x-icon name="plus" /> Record payment</button>@endcan
                        @endif
                    </div>
                </div>
                @forelse($order->payments as $payment)
                    <div class="flex items-center justify-between gap-3 border-b border-beige-100 px-5 py-3 last:border-0">
                        <div><p class="font-medium">@money($payment->amount) <span class="text-xs font-normal text-ink-400">via {{ $payment->method->label() }}</span> @if($payment->is_advance)<x-badge color="gold">Advance</x-badge>@endif</p>
                            <p class="text-xs text-ink-400">{{ $payment->receipt_number }} · {{ $payment->paid_on->format('d M Y') }} @if($payment->reference)· Ref {{ $payment->reference }}@endif @if($payment->receiver)· {{ $payment->receiver->name }}@endif</p></div>
                        <div class="flex">
                            <a href="{{ route('admin.payments.receipt', $payment) }}" target="_blank" class="btn-icon" title="Receipt"><x-icon name="printer" /></a>
                            @can('delete', $payment)<x-delete-button :url="route('admin.payments.destroy', $payment)" title="Delete payment?" confirm="The order balance will be recalculated." />@endcan
                        </div>
                    </div>
                @empty
                    <p class="px-5 py-6 text-center text-sm text-ink-400">No payments recorded yet.</p>
                @endforelse
            </div>

            {{-- Activity --}}
            <div class="card">
                <div class="card-header"><h2 class="card-title">Activity &amp; work notes</h2></div>
                <form method="POST" action="{{ route('admin.orders.notes', $order) }}" data-ajax class="flex flex-wrap gap-3 border-b border-beige-100 p-5">
                    @csrf
                    <input name="note" class="input flex-1" placeholder="Add a note (e.g. customer called to change sleeve length)" required>
                    <input type="number" name="progress" min="0" max="100" class="input w-28" placeholder="Progress %">
                    <button class="btn btn-dark"><x-icon name="send" /> Add</button>
                </form>
                <ol class="relative space-y-5 p-5 before:absolute before:bottom-5 before:left-[29px] before:top-5 before:w-px before:bg-beige-200">
                    @foreach($order->activities as $activity)
                        <li class="relative flex gap-4">
                            <span class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full ring-4 ring-white {{ ['status' => 'bg-blush-100 text-blush-700', 'assignment' => 'bg-sky-100 text-sky-700', 'progress' => 'bg-gold-100 text-gold-600', 'note' => 'bg-violet-100 text-violet-700'][$activity->type] ?? 'bg-beige-100 text-ink-500' }}">
                                <x-icon :name="['status' => 'circle-check', 'assignment' => 'user', 'progress' => 'chart-bar', 'note' => 'notebook-pen'][$activity->type] ?? 'info'" class="h-3.5 w-3.5" />
                            </span>
                            <div class="text-sm">
                                <p class="text-ink-800">{{ $activity->description }} @if($activity->progress !== null)<span class="text-gold-600">({{ $activity->progress }}%)</span>@endif</p>
                                <p class="text-xs text-ink-400">{{ $activity->user?->name ?? 'System' }} · {{ $activity->created_at->format('d M Y, g:i A') }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>

        <div class="space-y-6">
            {{-- Customer --}}
            <div class="card p-5">
                <p class="label">Customer</p>
                <a href="{{ route('admin.customers.show', $order->customer) }}" class="font-display text-2xl font-semibold hover:text-blush-700">{{ $order->customer?->name }}</a>
                <p class="text-sm text-ink-500">{{ $order->customer?->customer_code }} · {{ $order->customer?->phone }}</p>
                <div class="mt-4 flex gap-2">
                    <a href="tel:{{ $order->customer?->phone }}" class="btn btn-outline btn-sm"><x-icon name="phone" /> Call</a>
                    <a href="{{ \App\Support\WhatsAppLink::make($order->customer?->whatsappNumber(), 'Hello '.$order->customer?->name.', regarding your order '.$order->order_number.': ') }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-sm"><x-icon name="message-circle" /> WhatsApp</a>
                </div>
            </div>

            {{-- Update status --}}
            <div class="card">
                <div class="card-header"><h2 class="card-title">Update status</h2></div>
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" data-ajax class="card-body space-y-3">
                    @csrf @method('PATCH')
                    <select name="status" class="input">@foreach(\App\Enums\OrderStatus::cases() as $s)<option value="{{ $s->value }}" @selected($order->status === $s)>{{ $s->label() }}</option>@endforeach</select>
                    <input name="note" class="input" placeholder="Note (optional)">
                    <button class="btn btn-primary w-full">Update status</button>
                    <p class="help">Customers are notified on WhatsApp when enabled in settings.</p>
                </form>
            </div>

            {{-- Assignment --}}
            @can('assign', $order)
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Tailor</h2></div>
                    <form method="POST" action="{{ route('admin.orders.assign', $order) }}" data-ajax class="card-body space-y-3">
                        @csrf @method('PATCH')
                        <select name="assigned_to" class="input"><option value="">Unassigned</option>@foreach($tailors as $t)<option value="{{ $t->id }}" @selected($order->assigned_to === $t->id)>{{ $t->name }}</option>@endforeach</select>
                        <button class="btn btn-outline w-full">{{ $order->assigned_to ? 'Reassign' : 'Assign' }}</button>
                    </form>
                </div>
            @endcan

            {{-- Summary --}}
            <div class="card p-5 text-sm">
                <dl class="space-y-2.5">
                    <div class="flex justify-between"><dt class="text-ink-500">Trial date</dt><dd>{{ $order->trial_date?->format('D, d M Y') ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-500">Delivery date</dt><dd class="{{ $order->isOverdue() ? 'font-medium text-rose-600' : '' }}">{{ $order->delivery_date?->format('D, d M Y') ?? '—' }}</dd></div>
                    @if($order->delivered_at)<div class="flex justify-between"><dt class="text-ink-500">Delivered</dt><dd>{{ $order->delivered_at->format('d M Y') }}</dd></div>@endif
                    <div class="my-3 border-t border-beige-100"></div>
                    <div class="flex justify-between"><dt class="text-ink-500">Garments</dt><dd>@money($order->items_total)</dd></div>
                    @if($order->additional_charges > 0)<div class="flex justify-between"><dt class="text-ink-500">Additional {{ $order->additional_charges_note ? '('.$order->additional_charges_note.')' : '' }}</dt><dd>@money($order->additional_charges)</dd></div>@endif
                    @if($order->discount_amount > 0)<div class="flex justify-between"><dt class="text-ink-500">Discount {{ $order->discount_type === 'percent' ? '('.(float) $order->discount_value.'%)' : '' }}</dt><dd class="text-emerald-700">-@money($order->discount_amount)</dd></div>@endif
                    @if($order->cgst_amount > 0)<div class="flex justify-between"><dt class="text-ink-500">CGST {{ (float) $order->cgst_rate }}%</dt><dd>@money($order->cgst_amount)</dd></div><div class="flex justify-between"><dt class="text-ink-500">SGST {{ (float) $order->sgst_rate }}%</dt><dd>@money($order->sgst_amount)</dd></div>@endif
                    @if($order->igst_amount > 0)<div class="flex justify-between"><dt class="text-ink-500">IGST {{ (float) $order->igst_rate }}%</dt><dd>@money($order->igst_amount)</dd></div>@endif
                    <div class="flex justify-between border-t border-beige-100 pt-2.5 font-display text-2xl font-semibold"><dt>Total</dt><dd>@money($order->total)</dd></div>
                    <div class="flex justify-between text-emerald-700"><dt>Paid</dt><dd>@money($order->paid_amount)</dd></div>
                    <div class="flex justify-between font-medium {{ $order->balance > 0 ? 'text-rose-600' : 'text-emerald-700' }}"><dt>Balance</dt><dd>@money($order->balance)</dd></div>
                </dl>
            </div>

            {{-- WhatsApp log --}}
            @if($whatsappMessages->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h2 class="card-title">WhatsApp messages</h2></div>
                    @foreach($whatsappMessages as $message)
                        <div class="border-b border-beige-100 px-5 py-3 text-sm last:border-0">
                            <div class="flex items-center justify-between gap-2"><span class="text-xs font-medium">{{ $message->event?->label() ?? 'Message' }}</span><x-badge :color="$message->status->color()">{{ $message->status === \App\Enums\WhatsAppStatus::Accepted ? 'Accepted' : $message->status->label() }}</x-badge></div>
                            <p class="mt-1 line-clamp-2 text-xs text-ink-500">{{ $message->body }}</p>
                            @if($message->status === \App\Enums\WhatsAppStatus::ClickToChat)<a href="{{ $message->clickToChatUrl() }}" target="_blank" rel="noopener" class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-emerald-700 hover:underline"><x-icon name="send" class="h-3 w-3" /> Send via WhatsApp</a>@endif
                        </div>
                    @endforeach
                </div>
            @endif

            @can('delete', $order)
                <x-delete-button :url="route('admin.orders.destroy', $order)" label="Delete order" confirm="This order has no payments and will be permanently deleted with its invoice." />
            @endcan
        </div>
    </div>

    <x-modal name="payment" title="Record payment">
        <form method="POST" action="{{ route('admin.payments.store', $order) }}" data-ajax class="space-y-4">
            @csrf
            <p class="rounded-xl bg-cream-100 px-4 py-3 text-sm">Outstanding balance: <strong>@money($order->balance)</strong></p>
            <div class="grid grid-cols-2 gap-4">
                <x-input name="amount" type="number" step="0.01" min="1" :max="$order->balance" label="Amount ₹" :value="(float) $order->balance" required />
                <x-input name="paid_on" type="date" label="Date" :value="today()->toDateString()" :max="today()->toDateString()" required />
            </div>
            <x-select name="method" label="Payment method" :options="\App\Enums\PaymentMethod::options()" value="cash" required />
            <x-input name="reference" label="Reference / UTR" placeholder="Optional" />
            <x-textarea name="notes" label="Notes" rows="2" />
            <button class="btn btn-primary w-full">Save payment</button>
        </form>
    </x-modal>
@endsection
