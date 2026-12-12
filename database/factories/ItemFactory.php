<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'sku' => 'ITM-'.fake()->unique()->numerify('#####'),
            'name' => fake()->words(3, true),
            'unit' => fake()->randomElement(['pcs', 'box', 'unit', 'kg']),
            'current_stock' => fake()->numberBetween(0, 200),
            'description' => fake()->optional()->sentence(),
        ];
    }

    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'current_stock' => 0,
        ]);
    }
}
