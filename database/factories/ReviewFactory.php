<?php

namespace Database\Factories;

use App\Enums\ReviewAction;
use App\Models\Proposal;
use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proposal_id' => Proposal::factory(),
            'action' => ReviewAction::Approved,
        ];
    }
}
