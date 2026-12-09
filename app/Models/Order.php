<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\TaxType;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'order_number', 'customer_id', 'assigned_to', 'created_by', 'status', 'priority', 'order_date', 'trial_date', 'delivery_date', 'delivered_at',
    'items_total', 'additional_charges', 'additional_charges_note', 'discount_type', 'discount_value', 'discount_amount', 'taxable_amount',
    'tax_type', 'cgst_rate', 'sgst_rate', 'igst_rate', 'cgst_amount', 'sgst_amount', 'igst_amount', 'total', 'paid_amount', 'balance',
    'progress', 'special_instructions', 'internal_notes',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'tax_type' => TaxType::class,
            'order_date' => 'date',
            'trial_date' => 'date',
            'delivery_date' => 'date',
            'delivered_at' => 'datetime',
            'items_total' => 'decimal:2',
            'additional_charges' => 'decimal:2',
            'discount_value' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'cgst_rate' => 'decimal:2',
            'sgst_rate' => 'decimal:2',
            'igst_rate' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'igst_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function tailor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(OrderImage::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(OrderActivity::class)->latest('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_on')->orderBy('id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function isOverdue(): bool
    {
        return $this->delivery_date !== null
            && $this->status->isOpen()
            && $this->status !== OrderStatus::ReadyForDelivery
            && $this->delivery_date->lt(today());
    }

    public function totalTax(): float
    {
        return (float) $this->cgst_amount + (float) $this->sgst_amount + (float) $this->igst_amount;
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereNotIn('status', [OrderStatus::Delivered->value, OrderStatus::Cancelled->value]);
    }

    public function scopeOverdue(Builder $query): void
    {
        $query->whereNotIn('status', [OrderStatus::Delivered->value, OrderStatus::Cancelled->value, OrderStatus::ReadyForDelivery->value])
            ->whereDate('delivery_date', '<', today());
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        $query->when($term, fn (Builder $q) => $q->where(fn (Builder $w) => $w
            ->where('order_number', 'like', "%{$term}%")
            ->orWhereHas('customer', fn (Builder $c) => $c->search($term))));
    }
}
