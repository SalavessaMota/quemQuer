<?php

namespace Database\Factories;

use App\Enums\RatingOutcome;
use App\Models\Interest;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rating>
 */
class RatingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'interest_id' => Interest::factory()->accepted(),
            'user_id' => User::factory(),
            'rated_id' => User::factory(),
            'outcome' => RatingOutcome::Good,
        ];
    }
}
