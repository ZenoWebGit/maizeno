<?php

namespace Database\Factories;

use App\Models\CatalogExample;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CatalogExample>
 */
class CatalogExampleFactory extends Factory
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
            'external_id' => fake()->unique()->numberBetween(1, 999999),
            'reference' => $reference = strtoupper(fake()->bothify('??#?######')),
            'brand' => 'Marca Prova',
            'type' => 'Felpa',
            'name' => "Felpa uomo con cappuccio {$reference}",
            'summary_lines' => ['Composizione: 100% cotone', 'Modello con cappuccio', 'Tasca a marsupio', 'Vestibilità regolare'],
            'description' => rtrim(str_repeat(fake()->sentence(12).' ', 12)),
            'has_full_description' => true,
            'category_external_ids' => [],
            'is_active_on_shop' => true,
            'created_on_shop_at' => now()->subDays(10),
        ];
    }

    public function shortDescription(): static
    {
        return $this->state(fn (array $attributes) => [
            'description' => 'Acquista ora questa felpa: materiali di alta qualità.',
            'has_full_description' => false,
        ]);
    }
}
