@extends('pdf._layout', ['docTitle' => $invoice->tax_type === \App\Enums\TaxType::None ? 'Invoice' : 'Tax Invoice'])

@section('meta')
    <strong>{{ $invoice->invoice_number }}</strong><br>
    Date: {{ $invoice->invoice_date->format('d M Y') }}<br>
    Order: {{ $order->order_number }}<br>
    @if($invoice->is_cancelled)<span class="badge">CANCELLED</span>@endif
@endsection

@section('body')
    @include('pdf._customer', ['customer' => $invoice->customer])
    @include('pdf._items')
    @include('pdf._totals', ['doc' => $invoice, 'grand' => $invoice->grand_total])
    @if($invoice->tax_type !== \App\Enums\TaxType::None)<p class="small muted">Tax type: {{ $invoice->tax_type->label() }}@if($invoice->gstin) · Supplier GSTIN {{ $invoice->gstin }}@endif</p>@endif

    @if($order->payments->isNotEmpty())
        <h3 style="margin: 14px 0 6px; font-size: 11px;">Payments received</h3>
        <table class="grid"><thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th class="r">Amount</th></tr></thead><tbody>
            @foreach($order->payments as $p)<tr><td>{{ $p->receipt_number }}</td><td>{{ $p->paid_on->format('d M Y') }}</td><td>{{ $p->method->label() }}</td><td class="r">{{ \App\Support\Money::format($p->amount) }}</td></tr>@endforeach
        </tbody></table>
    @endif

    @if($settings->get('invoice_terms'))
        <div style="margin-top: 16px;" class="small"><strong>Terms &amp; Conditions</strong><br>{!! nl2br(e($settings->get('invoice_terms'))) !!}</div>
    @endif
    <table style="margin-top: 36px;"><tr><td></td><td class="r" style="width: 40%;"><div style="border-top: 1px solid #2b2326; padding-top: 4px;">For {{ $settings->shopName() }}<br><span class="small muted">Authorised signatory</span></div></td></tr></table>
@endsection
