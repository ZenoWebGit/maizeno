<?php

namespace Database\Factories;

use App\Models\ProductRun;
use App\Models\RunStep;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RunStep>
 */
class RunStepFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_run_id' => ProductRun::factory(),
            'name' => 'write',
            'status' => 'completed',
            'input_tokens' => 1000,
            'output_tokens' => 500,
        ];
    }
}
