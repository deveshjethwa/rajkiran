@extends('layouts.admin')
@section('title', 'Invoices')

@section('content')
    <x-page-header title="Invoices" subtitle="Invoices are generated automatically for every order." />
    <div class="card">
        <div class="border-b border-beige-100 p-4">
            <x-search-bar placeholder="Invoice #, order # or customer…">
                <select name="status" class="input w-auto"><option value="">All</option><option value="unpaid" @selected(request('status') === 'unpaid')>Balance due</option><option value="paid" @selected(request('status') === 'paid')>Fully paid</option><option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option></select>
                <input type="date" name="from" value="{{ request('from') }}" class="input w-auto">
                <input type="date" name="to" value="{{ request('to') }}" class="input w-auto">
            </x-search-bar>
        </div>
        @if($invoices->isNotEmpty())
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Order</th><th class="text-right">Total</th><th class="text-right">Paid</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @foreach($invoices as $invoice)
                        <tr>
                            <td class="font-medium"><a href="{{ route('admin.invoices.show', $invoice) }}" class="hover:text-blush-700">{{ $invoice->invoice_number }}</a></td>
                            <td>{{ $invoice->invoice_date->format('d M Y') }}</td>
                            <td>{{ $invoice->customer?->name }}</td>
                            <td>{{ $invoice->order?->order_number }}</td>
                            <td class="text-right">@money($invoice->grand_total)</td>
                            <td class="text-right">@money($invoice->order?->paid_amount)</td>
                            <td>
                                @if($invoice->is_cancelled)<x-badge color="rose">Cancelled</x-badge>
                                @elseif(($invoice->order?->balance ?? 0) <= 0)<x-badge color="emerald">Paid</x-badge>
                                @elseif(($invoice->order?->paid_amount ?? 0) > 0)<x-badge color="amber">Partial</x-badge>
                                @else<x-badge color="stone">Unpaid</x-badge>@endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ route('admin.invoices.pdf', $invoice) }}" target="_blank" class="btn-icon" title="Print"><x-icon name="printer" /></a>
                                <a href="{{ route('admin.invoices.pdf', [$invoice, 'download' => 1]) }}" class="btn-icon" title="Download"><x-icon name="download" /></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="border-t border-beige-100 p-4">{{ $invoices->links() }}</div>
        @else
            <x-empty-state icon="receipt" title="No invoices found" />
        @endif
    </div>
@endsection
