<?php

use App\Models\Customer;
use App\Models\Measurement;
use App\Models\Order;
use App\Models\User;
use App\Services\InvoiceService;

function customerWithAccount(): array
{
    $user = User::factory()->customer()->create();
    $customer = Customer::factory()->create(['user_id' => $user->id, 'email' => $user->email]);

    return [$user, $customer];
}

test('customers can see their own records', function () {
    [$user, $customer] = customerWithAccount();
    $order = Order::factory()->for($customer)->create();
    $measurement = Measurement::factory()->for($customer)->create();

    $this->actingAs($user)->get(route('customer.orders.show', $order))->assertOk()->assertSee($order->order_number);
    $this->actingAs($user)->get(route('customer.measurements.show', $measurement))->assertOk();
});

test('customers cannot see another customer\'s records', function () {
    [$user] = customerWithAccount();
    $other = Customer::factory()->create();
    $order = Order::factory()->for($other)->create();
    $measurement = Measurement::factory()->for($other)->create();
    $invoice = app(InvoiceService::class)->syncFromOrder($order);

    $this->actingAs($user)->get(route('customer.orders.show', $order))->assertForbidden();
    $this->actingAs($user)->get(route('customer.measurements.show', $measurement))->assertForbidden();
    $this->actingAs($user)->get(route('customer.invoices.pdf', $invoice))->assertForbidden();
});

test('customer order list only contains their own orders', function () {
    [$user, $customer] = customerWithAccount();
    $mine = Order::factory()->for($customer)->create();
    $theirs = Order::factory()->create();

    $this->actingAs($user)->get(route('customer.orders.index'))
        ->assertOk()
        ->assertSee($mine->order_number)
        ->assertDontSee($theirs->order_number);
});

test('staff can only open orders assigned to them', function () {
    $tailor = User::factory()->staff()->create();
    $assigned = Order::factory()->create(['assigned_to' => $tailor->id]);
    $other = Order::factory()->create();

    $this->actingAs($tailor)->get(route('staff.orders.show', $assigned))->assertOk();
    $this->actingAs($tailor)->get(route('staff.orders.show', $other))->assertForbidden();
});
