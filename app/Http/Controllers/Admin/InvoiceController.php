<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Support\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $invoices = Invoice::query()
            ->with(['customer', 'order'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->string('q')->trim()->toString();
                $q->where(fn ($w) => $w->where('invoice_number', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($c) => $c->search($term))
                    ->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', "%{$term}%")));
            })
            ->when($request->string('status')->toString() === 'unpaid', fn ($q) => $q->whereHas('order', fn ($o) => $o->where('balance', '>', 0))->where('is_cancelled', false))
            ->when($request->string('status')->toString() === 'paid', fn ($q) => $q->whereHas('order', fn ($o) => $o->where('balance', '<=', 0))->where('is_cancelled', false))
            ->when($request->string('status')->toString() === 'cancelled', fn ($q) => $q->where('is_cancelled', true))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('invoice_date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('invoice_date', '<=', $request->date('to')))
            ->latest('id')
            ->paginate(20)->withQueryString();

        return view('admin.invoices.index', ['invoices' => $invoices]);
    }

    public function show(Invoice $invoice): View
    {
        return view('admin.invoices.show', ['invoice' => $invoice->load(['order.items.category', 'order.payments', 'customer'])]);
    }

    public function pdf(Request $request, Invoice $invoice): Response
    {
        return Pdf::invoice($invoice, $request->boolean('download'));
    }
}
