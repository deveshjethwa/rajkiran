<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\TaxType;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_number' => 'RK-ORD-'.fake()->unique()->numerify('2######'),
            'customer_id' => Customer::factory(),
            'status' => OrderStatus::Pending,
            'priority' => 'normal',
            'order_date' => today(),
            'delivery_date' => today()->addDays(7),
            'items_total' => 1000,
            'additional_charges' => 0,
            'discount_type' => 'flat',
            'discount_value' => 0,
            'discount_amount' => 0,
            'taxable_amount' => 1000,
            'tax_type' => TaxType::None,
            'cgst_rate' => 0,
            'sgst_rate' => 0,
            'igst_rate' => 0,
            'cgst_amount' => 0,
            'sgst_amount' => 0,
            'igst_amount' => 0,
            'total' => 1000,
            'paid_amount' => 0,
            'balance' => 1000,
            'progress' => 0,
        ];
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(fn () => ['status' => $status, 'progress' => $status->progress()]);
    }
}
