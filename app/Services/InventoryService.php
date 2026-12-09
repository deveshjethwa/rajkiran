<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\LowStockAlert;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function __construct(protected Settings $settings) {}

    /**
     * @param  array{type: string, quantity: float|string, unit_price?: float|string|null, supplier_id?: int|null, order_id?: int|null, reference?: string|null, notes?: string|null}  $data
     */
    public function move(InventoryItem $item, array $data, User $actor): StockMovement
    {
        $type = StockMovementType::from($data['type']);

        $movement = DB::transaction(function () use ($item, $data, $type, $actor): StockMovement {
            $locked = InventoryItem::query()->lockForUpdate()->findOrFail($item->id);
            $quantity = round((float) $data['quantity'], 2);
            $current = (float) $locked->quantity;

            $newQuantity = match ($type) {
                StockMovementType::In => $current + $quantity,
                StockMovementType::Out => $current - $quantity,
                StockMovementType::Adjustment => $quantity,
            };

            if ($type !== StockMovementType::Adjustment && $quantity <= 0) {
                throw ValidationException::withMessages(['quantity' => 'Quantity must be greater than zero.']);
            }

            if ($newQuantity < 0) {
                throw ValidationException::withMessages(['quantity' => "Only {$current} {$locked->unit} in stock. You cannot remove {$quantity}."]);
            }

            $updates = ['quantity' => round($newQuantity, 2)];

            if ($type === StockMovementType::In && ! empty($data['unit_price'])) {
                $updates['purchase_price'] = $data['unit_price'];
            }

            if ($newQuantity > (float) $locked->min_quantity) {
                $updates['low_stock_notified_at'] = null;
            }

            $locked->update($updates);

            return $locked->movements()->create([
                'type' => $type,
                'quantity' => $type === StockMovementType::Adjustment ? round($newQuantity - $current, 2) : $quantity,
                'unit_price' => $data['unit_price'] ?? null,
                'balance_after' => round($newQuantity, 2),
                'supplier_id' => $data['supplier_id'] ?? null,
                'order_id' => $data['order_id'] ?? null,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'user_id' => $actor->id,
            ]);
        });

        $this->checkLowStock($item->refresh());

        return $movement;
    }

    public function checkLowStock(InventoryItem $item): void
    {
        if (! $this->settings->bool('low_stock_alerts') || ! $item->isLowStock() || $item->low_stock_notified_at) {
            return;
        }

        Notification::send(
            User::query()->whereIn('role', [Role::SuperAdmin->value, Role::Admin->value])->where('is_active', true)->get(),
            new LowStockAlert($item),
        );

        $item->update(['low_stock_notified_at' => now()]);
    }
}
