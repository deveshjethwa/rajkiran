<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Support\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        return view('customer.invoices.index', [
            'invoices' => DashboardController::customer($request)->invoices()->with('order')->latest('id')->paginate(15),
        ]);
    }

    public function pdf(Request $request, Invoice $invoice): Response
    {
        Gate::authorize('view', $invoice);

        return Pdf::invoice($invoice, $request->boolean('download', true));
    }
}
