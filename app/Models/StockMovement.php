<?php

namespace App\Models;

use App\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['inventory_item_id', 'order_id', 'supplier_id', 'type', 'quantity', 'unit_price', 'balance_after', 'reference', 'notes', 'user_id'])]
class StockMovement extends Model
{
    protected function casts(): array
    {
        return ['type' => StockMovementType::class, 'quantity' => 'decimal:2', 'unit_price' => 'decimal:2', 'balance_after' => 'decimal:2'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
