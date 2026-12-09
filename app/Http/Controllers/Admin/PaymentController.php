<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NotificationEvent;
use App\Enums\PaymentMethod;
use App\Enums\WhatsAppStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\WhatsAppService;
use App\Support\Money;
use App\Support\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Payment::query()
            ->with(['customer', 'order', 'receiver'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->string('q')->trim()->toString();
                $q->where(fn ($w) => $w->where('receipt_number', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($c) => $c->search($term))
                    ->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', "%{$term}%")));
            })
            ->when($request->filled('method'), fn ($q) => $q->where('method', $request->string('method')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('paid_on', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('paid_on', '<=', $request->date('to')));

        return view('admin.payments.index', [
            'total' => (float) (clone $query)->sum('amount'),
            'payments' => $query->latest('paid_on')->latest('id')->paginate(20)->withQueryString(),
            'methods' => PaymentMethod::options(),
            'outstanding' => Order::query()->with('customer')->where('status', '!=', 'cancelled')->where('balance', '>', 0)->orderBy('delivery_date')->take(10)->get(),
        ]);
    }

    public function store(Request $request, Order $order, PaymentService $payments): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', Payment::class);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:9999999'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:100'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payment = $payments->record($order, $data, $request->user());

        $message = 'Payment of '.Money::format($payment->amount).' recorded (Receipt '.$payment->receipt_number.').';

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'reload' => true])
            : back()->with('success', $message);
    }

    public function receipt(Request $request, Payment $payment): Response
    {
        return Pdf::paymentReceipt($payment, $request->boolean('download'));
    }

    public function destroy(Request $request, Payment $payment, PaymentService $payments): RedirectResponse|JsonResponse
    {
        Gate::authorize('delete', $payment);

        $payments->delete($payment, $request->user());

        return $request->expectsJson()
            ? response()->json(['message' => 'Payment deleted and balance updated.', 'reload' => true])
            : back()->with('success', 'Payment deleted and balance updated.');
    }

    public function reminder(Request $request, Order $order, WhatsAppService $whatsapp): RedirectResponse|JsonResponse
    {
        $order->load('customer');

        if ((float) $order->balance <= 0) {
            $message = 'This order has no outstanding balance.';

            return $request->expectsJson() ? response()->json(['message' => $message], 422) : back()->with('error', $message);
        }

        $sent = $whatsapp->notify(NotificationEvent::PaymentReminder, $order->customer, $order, [
            'order_number' => $order->order_number,
            'balance' => Money::format($order->balance),
            'total' => Money::format($order->total),
        ], $request->user(), force: true);

        $message = $sent && $sent->status === WhatsAppStatus::ClickToChat
            ? 'WhatsApp API is not configured. Use the click-to-chat link to send the reminder.'
            : 'Payment reminder queued for WhatsApp.';

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'url' => $sent?->status === WhatsAppStatus::ClickToChat ? $sent->clickToChatUrl() : null, 'reload' => true])
            : back()->with('success', $message);
    }
}
