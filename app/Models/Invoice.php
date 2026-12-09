<?php

namespace App\Models;

use App\Enums\TaxType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'invoice_number', 'order_id', 'customer_id', 'invoice_date', 'items_total', 'stitching_total', 'material_total', 'additional_charges',
    'discount_amount', 'taxable_amount', 'tax_type', 'gstin', 'cgst_rate', 'sgst_rate', 'igst_rate', 'cgst_amount', 'sgst_amount', 'igst_amount',
    'grand_total', 'is_cancelled', 'notes',
])]
class Invoice extends Model
{
    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'tax_type' => TaxType::class,
            'items_total' => 'decimal:2',
            'stitching_total' => 'decimal:2',
            'material_total' => 'decimal:2',
            'additional_charges' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'igst_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'is_cancelled' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }
}
