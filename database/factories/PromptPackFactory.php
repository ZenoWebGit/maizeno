<?php

namespace Database\Factories;

use App\Models\PromptPack;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PromptPack>
 */
class PromptPackFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shop_id' => Shop::factory(),
            'version' => 1,
            'body' => 'Guida di stile di prova.',
            'is_active' => true,
        ];
    }
}
