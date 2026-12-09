<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Support\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $customer = DashboardController::customer($request);

        return view('customer.payments.index', [
            'payments' => $customer->payments()->with('order')->latest('paid_on')->latest('id')->paginate(15),
            'outstanding' => $customer->orders()->where('status', '!=', 'cancelled')->where('balance', '>', 0)->get(),
        ]);
    }

    public function receipt(Request $request, Payment $payment): Response
    {
        Gate::authorize('view', $payment);

        return Pdf::paymentReceipt($payment, $request->boolean('download', true));
    }
}
