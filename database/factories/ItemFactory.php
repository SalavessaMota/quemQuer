<?php

namespace Database\Factories;

use App\Enums\Category;
use App\Enums\Condition;
use App\Enums\District;
use App\Enums\ItemStatus;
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
        ];
    }

    public function reserved(): static
    {
        return $this->state(fn (): array => ['status' => ItemStatus::Reserved]);
    }

    public function donated(): static
    {
        return $this->state(fn (): array => ['status' => ItemStatus::Donated]);
    }
}
