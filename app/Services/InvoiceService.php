<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Invoice;
use App\Models\Order;
use App\Support\SequenceGenerator;
use App\Support\Settings;

class InvoiceService
{
    public function __construct(protected SequenceGenerator $sequences, protected Settings $settings) {}

    /**
     * Create the invoice for an order, or refresh its figures from the order.
     */
    public function syncFromOrder(Order $order): Invoice
    {
        $order->loadMissing('items');

        $stitching = $order->items->sum(fn ($i) => (float) $i->stitching_charge * $i->quantity);
        $material = $order->items->sum(fn ($i) => ((float) $i->material_charge + (float) $i->extra_charge) * $i->quantity);

        $attributes = [
            'customer_id' => $order->customer_id,
            'items_total' => $order->items_total,
            'stitching_total' => round($stitching, 2),
            'material_total' => round($material, 2),
            'additional_charges' => $order->additional_charges,
            'discount_amount' => $order->discount_amount,
            'taxable_amount' => $order->taxable_amount,
            'tax_type' => $order->tax_type,
            'cgst_rate' => $order->cgst_rate,
            'sgst_rate' => $order->sgst_rate,
            'igst_rate' => $order->igst_rate,
            'cgst_amount' => $order->cgst_amount,
            'sgst_amount' => $order->sgst_amount,
            'igst_amount' => $order->igst_amount,
            'grand_total' => $order->total,
            'is_cancelled' => $order->status === OrderStatus::Cancelled,
        ];

        $invoice = $order->invoice()->first();

        if ($invoice) {
            $invoice->update($attributes);

            return $invoice;
        }

        return $order->invoice()->create($attributes + [
            'invoice_number' => $this->sequences->invoiceNumber(),
            'invoice_date' => today(),
            'gstin' => $this->settings->get('gstin') ?: null,
        ]);
    }
}
