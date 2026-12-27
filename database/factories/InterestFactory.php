<?php

namespace Database\Factories;

use App\Enums\InterestStatus;
use App\Models\Interest;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Interest>
 */
class InterestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'item_id' => Item::factory(),
            'user_id' => User::factory(),
            'message' => fake()->sentence(),
            'status' => InterestStatus::Pending,
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn (): array => [
            'status' => InterestStatus::Accepted,
            'responded_at' => now(),
        ]);
    }

    public function declined(): static
    {
        return $this->state(fn (): array => [
            'status' => InterestStatus::Declined,
            'responded_at' => now(),
        ]);
    }
}
