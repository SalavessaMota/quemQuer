<?php

namespace Database\Factories;

use App\Enums\Category;
use App\Enums\Condition;
use App\Enums\District;
use App\Enums\ItemStatus;
use App\Enums\ReviewStatus;
use App\Models\Item;
use App\Models\User;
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
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'category' => fake()->randomElement(Category::cases()),
            'condition' => fake()->randomElement(Condition::cases()),
            'district' => fake()->randomElement(District::cases()),
            'locality' => fake()->city(),
            'status' => ItemStatus::Available,
            'review_status' => ReviewStatus::Approved,
        ];
    }

    public function reserved(): static
    {
        return $this->state(fn (): array => ['status' => ItemStatus::Reserved]);
    }

    public function pendingReview(): static
    {
        return $this->state(fn (): array => ['review_status' => ReviewStatus::Pending, 'review_note' => 'Primeiras doações da conta']);
    }

    public function removed(): static
    {
        return $this->state(fn (): array => ['review_status' => ReviewStatus::Removed, 'removal_reason' => 'Artigo proibido.', 'reviewed_at' => now()]);
    }

    public function donated(): static
    {
        return $this->state(fn (): array => ['status' => ItemStatus::Donated]);
    }
}
