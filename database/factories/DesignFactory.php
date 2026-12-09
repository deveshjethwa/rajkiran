<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Design;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Design>
 */
class DesignFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = Str::title(fake()->unique()->words(3, true));

        return [
            'category_id' => Category::factory(),
            'title' => $title,
            'slug' => Str::slug($title),
            'design_code' => 'D-'.fake()->unique()->numerify('####'),
            'description' => fake()->paragraph(),
            'price_from' => 1200,
            'estimated_days' => 10,
            'is_featured' => false,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
