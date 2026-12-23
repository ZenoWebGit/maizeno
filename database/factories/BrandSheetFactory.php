<?php

namespace Database\Factories;

use App\Models\BrandSheet;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BrandSheet>
 */
class BrandSheetFactory extends Factory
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
            'name' => 'Marca Prova',
            'official_domains' => ['example.com'],
            'retailer_domains' => [],
        ];
    }
}
