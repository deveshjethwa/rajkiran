<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderActivity;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(protected SequenceGenerator $sequences, protected WhatsAppService $whatsapp) {}

    /**
     * Record a payment against an order. The order row is locked so that
     * concurrent payments cannot over-collect the balance.
     *
     * @param  array{amount: float|string, method: string, reference?: string|null, paid_on?: string|null, is_advance?: bool, notes?: string|null}  $data
     */
    public function record(Order $order, array $data, User $actor, bool $notify = true): Payment
    {
        $payment = DB::transaction(function () use ($order, $data, $actor): Payment {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->status === OrderStatus::Cancelled) {
                throw ValidationException::withMessages(['amount' => 'Payments cannot be recorded against a cancelled order.']);
            }

            $amount = Money::toPaise($data['amount']);
            $balance = Money::toPaise($locked->total) - Money::toPaise($locked->paid_amount);

            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'The payment amount must be greater than zero.']);
            }

            if ($amount > $balance) {
                throw ValidationException::withMessages(['amount' => 'The payment amount cannot exceed the outstanding balance of '.Money::format(Money::fromPaise($balance)).'.']);
            }

            $payment = $locked->payments()->create([
                'receipt_number' => $this->sequences->receiptNumber(),
                'customer_id' => $locked->customer_id,
                'amount' => Money::fromPaise($amount),
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'paid_on' => $data['paid_on'] ?? today()->toDateString(),
                'is_advance' => (bool) ($data['is_advance'] ?? false),
                'notes' => $data['notes'] ?? null,
                'received_by' => $actor->id,
            ]);

            $this->refreshTotals($locked);

            $locked->activities()->create([
                'user_id' => $actor->id,
                'type' => OrderActivity::TYPE_SYSTEM,
                'description' => 'Payment of '.Money::format($payment->amount).' received via '.$payment->method->label().' (Receipt '.$payment->receipt_number.').',
            ]);

            return $payment;
        });

        if ($notify) {
            $this->whatsapp->notifyForPayment($payment->load('order.customer'), $actor);
        }

        return $payment;
    }

    public function delete(Payment $payment, User $actor): void
    {
        DB::transaction(function () use ($payment, $actor): void {
            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);
            $payment->delete();
            $this->refreshTotals($order);

            $order->activities()->create([
                'user_id' => $actor->id,
                'type' => OrderActivity::TYPE_SYSTEM,
                'description' => 'Payment '.$payment->receipt_number.' of '.Money::format($payment->amount).' was deleted.',
            ]);
        });
    }

    public function refreshTotals(Order $order): void
    {
        $paid = Money::toPaise($order->payments()->sum('amount'));

        $order->update([
            'paid_amount' => Money::fromPaise($paid),
            'balance' => Money::fromPaise(Money::toPaise($order->total) - $paid),
        ]);
    }
}
