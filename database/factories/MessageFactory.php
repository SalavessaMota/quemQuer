<?php

namespace Database\Factories;

use App\Models\Interest;
use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    /**
     * By default the message is written by the requester of an accepted request.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'interest_id' => Interest::factory()->accepted(),
            'user_id' => fn (array $attributes) => Interest::query()->whereKey($attributes['interest_id'])->sole()->user_id,
            'body' => fake()->sentence(),
        ];
    }
}
