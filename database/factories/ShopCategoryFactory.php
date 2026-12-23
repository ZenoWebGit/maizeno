<?php

namespace Database\Factories;

use App\Enums\CategoryLabel;
use App\Models\Shop;
use App\Models\ShopCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShopCategory>
 */
class ShopCategoryFactory extends Factory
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
            'external_id' => fake()->unique()->numberBetween(3, 99999),
            'name' => ucfirst(fake()->unique()->words(2, true)),
            'label' => CategoryLabel::Unclassified,
            'is_active' => true,
        ];
    }

    public function label(CategoryLabel $label): static
    {
        return $this->state(fn (array $attributes) => [
            'label' => $label,
        ]);
    }
}
