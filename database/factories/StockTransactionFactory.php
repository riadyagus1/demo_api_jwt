<?php

namespace Database\Factories;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockTransaction>
 */
class StockTransactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement([TransactionType::In, TransactionType::Out]);
        $date = fake()->dateTimeBetween('-30 days', 'now');
        $prefix = $type === TransactionType::In ? 'TRX-IN' : 'TRX-OUT';

        return [
            'reference_code' => $prefix.'-'.$date->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'item_id' => Item::factory(),
            'supplier_id' => $type === TransactionType::In ? Supplier::factory() : null,
            'user_id' => User::factory(),
            'approved_by' => null,
            'type' => $type,
            'quantity' => fake()->numberBetween(1, 50),
            'status' => TransactionStatus::Pending,
            'notes' => fake()->optional()->sentence(),
            'rejection_reason' => null,
            'transaction_date' => $date->format('Y-m-d'),
            'approved_at' => null,
        ];
    }

    public function stockIn(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => TransactionType::In,
            'supplier_id' => Supplier::factory(),
            'reference_code' => 'TRX-IN-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
        ]);
    }

    public function stockOut(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => TransactionType::Out,
            'supplier_id' => null,
            'reference_code' => 'TRX-OUT-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TransactionStatus::Pending,
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => null,
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TransactionStatus::Approved,
            'approved_by' => User::factory()->admin(),
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TransactionStatus::Rejected,
            'approved_by' => User::factory()->admin(),
            'approved_at' => now(),
            'rejection_reason' => fake()->sentence(),
        ]);
    }
}
