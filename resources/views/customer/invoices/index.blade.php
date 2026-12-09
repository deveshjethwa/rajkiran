@extends('layouts.portal')
@section('title', 'My Invoices')

@section('content')
    <x-page-header title="Invoices" />
    <div class="card">
        @if($invoices->isNotEmpty())
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Invoice</th><th>Date</th><th>Order</th><th class="text-right">Amount</th><th></th></tr></thead>
                <tbody>
                    @foreach($invoices as $invoice)
                        <tr>
                            <td class="font-medium">{{ $invoice->invoice_number }} @if($invoice->is_cancelled)<x-badge color="stone">Cancelled</x-badge>@endif</td>
                            <td>{{ $invoice->invoice_date->format('d M Y') }}</td>
                            <td><a href="{{ route('customer.orders.show', $invoice->order) }}" class="text-blush-700 hover:underline">{{ $invoice->order?->order_number }}</a></td>
                            <td class="text-right font-medium">@money($invoice->grand_total)</td>
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ route('customer.invoices.pdf', [$invoice, 'download' => 0]) }}" target="_blank" class="btn-icon" title="View"><x-icon name="eye" /></a>
                                <a href="{{ route('customer.invoices.pdf', $invoice) }}" class="btn-icon" title="Download"><x-icon name="download" /></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            @if($invoices->hasPages())<div class="border-t border-beige-100 p-4">{{ $invoices->links() }}</div>@endif
        @else
            <x-empty-state icon="receipt" title="No invoices yet" />
        @endif
    </div>
@endsection
