@extends('layouts.admin')
@section('title', $invoice->invoice_number)

@section('content')
    @php $order = $invoice->order; @endphp
    <x-page-header :title="'Invoice '.$invoice->invoice_number" :subtitle="$invoice->customer?->name.' · '.$invoice->invoice_date->format('d M Y')" :back="route('admin.invoices.index')">
        <a href="{{ route('admin.invoices.pdf', $invoice) }}" target="_blank" class="btn btn-outline"><x-icon name="printer" /> Print</a>
        <a href="{{ route('admin.invoices.pdf', [$invoice, 'download' => 1]) }}" class="btn btn-primary"><x-icon name="download" /> Download PDF</a>
        <a href="{{ \App\Support\WhatsAppLink::make($invoice->customer?->whatsappNumber(), 'Hello '.$invoice->customer?->name.', your invoice '.$invoice->invoice_number.' for '.\App\Support\Money::format($invoice->grand_total).' is ready. Balance due: '.\App\Support\Money::format($order->balance).'.') }}" target="_blank" rel="noopener" class="btn btn-whatsapp"><x-icon name="message-circle" /> Share</a>
    </x-page-header>

    <div class="card mx-auto max-w-4xl p-8 sm:p-12">
        <div class="flex flex-wrap items-start justify-between gap-6 border-b border-beige-200 pb-8">
            <div>@include('partials.logo')<p class="mt-3 max-w-xs text-sm text-ink-500">{{ $settings->fullAddress() }}<br>{{ $settings->get('shop_phone') }} {{ $settings->get('shop_email') }}</p>@if($invoice->gstin)<p class="mt-1 text-sm">GSTIN: <strong>{{ $invoice->gstin }}</strong></p>@endif</div>
            <div class="text-right">
                <p class="font-display text-4xl font-semibold text-blush-700">{{ $invoice->tax_type === \App\Enums\TaxType::None ? 'INVOICE' : 'TAX INVOICE' }}</p>
                <p class="mt-2 text-sm"># {{ $invoice->invoice_number }}</p>
                <p class="text-sm text-ink-500">Date: {{ $invoice->invoice_date->format('d M Y') }}</p>
                <p class="text-sm text-ink-500">Order: {{ $order->order_number }}</p>
                @if($invoice->is_cancelled)<x-badge color="rose" class="mt-2">Cancelled</x-badge>@endif
            </div>
        </div>
        <div class="grid gap-6 py-6 sm:grid-cols-2">
            <div><p class="label">Billed to</p><p class="font-medium">{{ $invoice->customer?->name }}</p><p class="text-sm text-ink-500">{{ $invoice->customer?->customer_code }} · {{ $invoice->customer?->phone }}<br>{{ $invoice->customer?->address }}</p></div>
            <div class="sm:text-right"><p class="label">Delivery</p><p class="text-sm">{{ $order->delivery_date?->format('d M Y') ?? '—' }}</p></div>
        </div>
        <table class="table">
            <thead><tr><th>#</th><th>Garment</th><th class="text-right">Qty</th><th class="text-right">Rate</th><th class="text-right">Amount</th></tr></thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr><td>{{ $loop->iteration }}</td><td><p class="font-medium">{{ $item->garment_name }}</p><p class="text-xs text-ink-400">Stitching @money($item->stitching_charge) @if($item->material_charge > 0)+ material @money($item->material_charge)@endif @if($item->extra_charge > 0)+ extra @money($item->extra_charge)@endif</p></td><td class="text-right">{{ $item->quantity }}</td><td class="text-right">@money($item->unitPrice())</td><td class="text-right">@money($item->line_total)</td></tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-6 flex justify-end">
            <dl class="w-full max-w-xs space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-ink-500">Stitching charges</dt><dd>@money($invoice->stitching_total)</dd></div>
                <div class="flex justify-between"><dt class="text-ink-500">Material &amp; extra</dt><dd>@money($invoice->material_total)</dd></div>
                @if($invoice->additional_charges > 0)<div class="flex justify-between"><dt class="text-ink-500">Additional charges</dt><dd>@money($invoice->additional_charges)</dd></div>@endif
                @if($invoice->discount_amount > 0)<div class="flex justify-between"><dt class="text-ink-500">Discount</dt><dd>-@money($invoice->discount_amount)</dd></div>@endif
                <div class="flex justify-between"><dt class="text-ink-500">Taxable value</dt><dd>@money($invoice->taxable_amount)</dd></div>
                @if($invoice->cgst_amount > 0)<div class="flex justify-between"><dt class="text-ink-500">CGST @ {{ (float) $invoice->cgst_rate }}%</dt><dd>@money($invoice->cgst_amount)</dd></div><div class="flex justify-between"><dt class="text-ink-500">SGST @ {{ (float) $invoice->sgst_rate }}%</dt><dd>@money($invoice->sgst_amount)</dd></div>@endif
                @if($invoice->igst_amount > 0)<div class="flex justify-between"><dt class="text-ink-500">IGST @ {{ (float) $invoice->igst_rate }}%</dt><dd>@money($invoice->igst_amount)</dd></div>@endif
                <div class="flex justify-between border-t border-beige-200 pt-2 font-display text-2xl font-semibold"><dt>Grand total</dt><dd>@money($invoice->grand_total)</dd></div>
                <div class="flex justify-between text-emerald-700"><dt>Paid</dt><dd>@money($order->paid_amount)</dd></div>
                <div class="flex justify-between font-medium {{ $order->balance > 0 ? 'text-rose-600' : '' }}"><dt>Balance due</dt><dd>@money($order->balance)</dd></div>
            </dl>
        </div>
        <p class="mt-4 text-right text-xs italic text-ink-500">{{ \App\Support\Money::inWords($invoice->grand_total) }}</p>
        @if($order->payments->isNotEmpty())
            <div class="mt-8"><p class="label">Payment history</p>
                @foreach($order->payments as $p)<p class="text-sm">{{ $p->paid_on->format('d M Y') }} — @money($p->amount) via {{ $p->method->label() }} ({{ $p->receipt_number }})</p>@endforeach
            </div>
        @endif
    </div>
@endsection
