<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'contact_person', 'phone', 'email', 'gstin', 'address', 'notes'])]
class Supplier extends Model
{
    public function items(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }
}
