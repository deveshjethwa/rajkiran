<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Measurement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Measurement>
 */
class MeasurementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'title' => 'Blouse measurement',
            'garment_type' => 'Blouse',
            'unit' => 'in',
            'measured_on' => today(),
            'values' => [
                ['key' => 'bust', 'label' => 'Bust', 'value' => '34'],
                ['key' => 'waist', 'label' => 'Waist', 'value' => '30'],
                ['key' => 'shoulder', 'label' => 'Shoulder', 'value' => '14'],
            ],
        ];
    }
}
