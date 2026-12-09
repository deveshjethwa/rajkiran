<?php

use App\Enums\OrderStatus;
use App\Enums\TaxType;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderCalculator;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Validation\ValidationException;

test('intra-state GST is split equally into CGST and SGST', function () {
    $totals = app(OrderCalculator::class)->calculate(
        [['quantity' => 2, 'stitching_charge' => 500, 'material_charge' => 0, 'extra_charge' => 0]],
        100, 'flat', 0, TaxType::IntraState, 5,
    );

    expect($totals['items_total'])->toEqual(1000.0)
        ->and($totals['taxable_amount'])->toEqual(1100.0)
        ->and($totals['cgst_amount'])->toEqual(27.5)
        ->and($totals['sgst_amount'])->toEqual(27.5)
        ->and($totals['igst_amount'])->toEqual(0.0)
        ->and($totals['total'])->toEqual(1155.0);
});

test('inter-state GST is charged as IGST after discount', function () {
    $totals = app(OrderCalculator::class)->calculate(
        [['quantity' => 1, 'stitching_charge' => 1200, 'material_charge' => 300, 'extra_charge' => 0]],
        0, 'percent', 10, TaxType::InterState, 12,
    );

    expect($totals['discount_amount'])->toEqual(150.0)
        ->and($totals['taxable_amount'])->toEqual(1350.0)
        ->and($totals['igst_amount'])->toEqual(162.0)
        ->and($totals['cgst_amount'])->toEqual(0.0)
        ->and($totals['total'])->toEqual(1512.0);
});

test('a flat discount can never exceed the order value', function () {
    $totals = app(OrderCalculator::class)->calculate(
        [['quantity' => 1, 'stitching_charge' => 400]], 0, 'flat', 9999, TaxType::None, 0,
    );

    expect($totals['discount_amount'])->toEqual(400.0)->and($totals['total'])->toEqual(0.0);
});

test('admins can create an order with an advance payment and invoice', function () {
    $admin = User::factory()->admin()->create();
    $customer = Customer::factory()->create();

    $this->actingAs($admin)->post(route('admin.orders.store'), [
        'customer_id' => $customer->id,
        'order_date' => today()->toDateString(),
        'delivery_date' => today()->addWeek()->toDateString(),
        'status' => 'confirmed',
        'priority' => 'normal',
        'items' => [['garment_name' => 'Bridal Blouse', 'quantity' => 1, 'stitching_charge' => 2500, 'material_charge' => 500]],
        'discount_type' => 'flat',
        'discount_value' => 0,
        'tax_type' => 'none',
        'advance_amount' => 1000,
        'advance_method' => 'upi',
    ])->assertSessionHasNoErrors();

    $order = Order::query()->latest('id')->firstOrFail();

    expect((float) $order->total)->toEqual(3000.0)
        ->and((float) $order->paid_amount)->toEqual(1000.0)
        ->and((float) $order->balance)->toEqual(2000.0)
        ->and($order->invoice)->not->toBeNull()
        ->and((float) $order->invoice->grand_total)->toEqual(3000.0)
        ->and($order->items)->toHaveCount(1);
});

test('payments cannot exceed the outstanding balance', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->create(['total' => 1000, 'balance' => 1000]);

    app(PaymentService::class)->record($order, ['amount' => 600, 'method' => 'cash'], $admin, notify: false);

    expect(fn () => app(PaymentService::class)->record($order->refresh(), ['amount' => 500, 'method' => 'cash'], $admin, notify: false))
        ->toThrow(ValidationException::class);

    expect((float) $order->refresh()->balance)->toEqual(400.0);
});

test('recording and deleting a payment keeps order totals in sync', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->create(['total' => 1500, 'balance' => 1500]);

    $this->actingAs($admin)->post(route('admin.payments.store', $order), [
        'amount' => 1500, 'method' => 'cash', 'paid_on' => today()->toDateString(),
    ])->assertSessionHasNoErrors();

    expect((float) $order->refresh()->balance)->toEqual(0.0);

    $payment = $order->payments()->firstOrFail();
    $this->actingAs($admin)->delete(route('admin.payments.destroy', $payment));

    expect((float) $order->refresh()->balance)->toEqual(1500.0)->and((float) $order->paid_amount)->toEqual(0.0);
});

test('payments are rejected for cancelled orders', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->status(OrderStatus::Cancelled)->create();

    expect(fn () => app(PaymentService::class)->record($order, ['amount' => 100, 'method' => 'cash'], $admin, notify: false))
        ->toThrow(ValidationException::class);
});

test('status changes are logged in the order history', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->create();

    app(OrderService::class)->changeStatus($order, OrderStatus::Stitching, $admin, 'Started');

    expect($order->refresh()->status)->toBe(OrderStatus::Stitching)
        ->and($order->activities()->where('type', 'status')->exists())->toBeTrue();
});
