<?php

use App\Models\Measurement;
use App\Models\Order;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\PaymentService;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->order = Order::factory()->create();
    $this->order->items()->create(['garment_name' => 'Kurti', 'quantity' => 1, 'stitching_charge' => 1000, 'line_total' => 1000]);
});

test('invoice PDF is generated', function () {
    $invoice = app(InvoiceService::class)->syncFromOrder($this->order);

    $this->actingAs($this->admin)->get(route('admin.invoices.pdf', [$invoice, 'download' => 1]))
        ->assertOk()->assertHeader('content-type', 'application/pdf');
});

test('order receipt PDF is generated', function () {
    $this->actingAs($this->admin)->get(route('admin.orders.receipt', $this->order))
        ->assertOk()->assertHeader('content-type', 'application/pdf');
});

test('payment receipt PDF is generated', function () {
    $payment = app(PaymentService::class)->record($this->order, ['amount' => 500, 'method' => 'upi'], $this->admin, notify: false);

    $this->actingAs($this->admin)->get(route('admin.payments.receipt', $payment))
        ->assertOk()->assertHeader('content-type', 'application/pdf');
});

test('measurement sheet PDF is generated', function () {
    $measurement = Measurement::factory()->create();

    $this->actingAs($this->admin)->get(route('admin.measurements.pdf', $measurement))
        ->assertOk()->assertHeader('content-type', 'application/pdf');
});

test('reports export to PDF and Excel', function (string $format) {
    $this->actingAs($this->admin)->get(route('admin.reports.export', ['daily-sales', $format]))->assertOk();
})->with(['pdf', 'xlsx']);
