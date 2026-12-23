<?php

namespace Database\Factories;

use App\Enums\RunStatus;
use App\Models\ProductRun;
use App\Models\TrackedProduct;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductRun>
 */
class ProductRunFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tracked_product_id' => TrackedProduct::factory(),
            'idempotency_key' => Str::uuid()->toString(),
            'status' => RunStatus::Completed,
            'started_at' => now(),
            'finished_at' => now(),
        ];
    }
}
