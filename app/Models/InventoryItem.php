<?php

namespace App\Models;

use App\Enums\InventoryCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['sku', 'name', 'category', 'supplier_id', 'unit', 'color', 'quantity', 'min_quantity', 'purchase_price', 'location', 'notes', 'is_active', 'low_stock_notified_at'])]
class InventoryItem extends Model
{
    protected function casts(): array
    {
        return [
            'category' => InventoryCategory::class,
            'quantity' => 'decimal:2',
            'min_quantity' => 'decimal:2',
            'purchase_price' => 'decimal:2',
            'is_active' => 'boolean',
            'low_stock_notified_at' => 'datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest('id');
    }

    public function isLowStock(): bool
    {
        return (float) $this->quantity <= (float) $this->min_quantity;
    }

    public function stockValue(): float
    {
        return round((float) $this->quantity * (float) $this->purchase_price, 2);
    }

    public function scopeLowStock(Builder $query): void
    {
        $query->whereColumn('quantity', '<=', 'min_quantity');
    }
}
