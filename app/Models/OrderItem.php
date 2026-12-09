<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'category_id', 'service_id', 'design_id', 'measurement_id', 'garment_name', 'quantity', 'stitching_charge', 'material_charge', 'extra_charge', 'line_total', 'fabric_details', 'fabric_color', 'fabric_by_customer', 'instructions'])]
class OrderItem extends Model
{
    protected function casts(): array
    {
        return [
            'stitching_charge' => 'decimal:2',
            'material_charge' => 'decimal:2',
            'extra_charge' => 'decimal:2',
            'line_total' => 'decimal:2',
            'fabric_by_customer' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function design(): BelongsTo
    {
        return $this->belongsTo(Design::class);
    }

    public function measurement(): BelongsTo
    {
        return $this->belongsTo(Measurement::class);
    }

    public function unitPrice(): float
    {
        return (float) $this->stitching_charge + (float) $this->material_charge + (float) $this->extra_charge;
    }
}
