<?php

namespace App\Notifications;

use App\Models\InventoryItem;
use Illuminate\Notifications\Notification;

class LowStockAlert extends Notification
{
    public function __construct(public InventoryItem $item) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'icon' => 'package-x',
            'title' => 'Low stock: '.$this->item->name,
            'message' => "Only {$this->item->quantity} {$this->item->unit} left (minimum {$this->item->min_quantity}).",
            'url' => route('admin.inventory.show', $this->item),
        ];
    }
}
