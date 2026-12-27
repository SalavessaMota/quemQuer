<?php

namespace Database\Factories;

use App\Enums\ReportReason;
use App\Models\Item;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'reportable_type' => 'item',
            'reportable_id' => Item::factory(),
            'reason' => ReportReason::Prohibited,
            'details' => fake()->sentence(),
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn (): array => ['reportable_type' => 'user', 'reportable_id' => $user->id]);
    }

    public function forItem(Item $item): static
    {
        return $this->state(fn (): array => ['reportable_type' => 'item', 'reportable_id' => $item->id]);
    }
}
