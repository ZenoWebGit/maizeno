<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Shop;
use App\Models\TrackedProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrackedProduct>
 */
class TrackedProductFactory extends Factory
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
            'external_id' => fake()->unique()->numberBetween(1000, 999999),
            'reference' => $reference = strtoupper(fake()->bothify('??#?######')),
            'brand' => 'Marca Prova',
            'status' => ProductStatus::Detected,
            'snapshot' => [
                'id_product' => 1,
                'reference' => $reference,
                'active' => true,
                'brand' => ['id' => 3, 'name' => 'Marca Prova'],
                'default_category' => ['id' => 10, 'name' => 'Felpa'],
                'categories' => [['id' => 10, 'name' => 'Felpa']],
                'features' => [
                    ['id_feature' => 1, 'name' => 'Reparto', 'id_feature_value' => 11, 'value' => 'Uomo'],
                    ['id_feature' => 2, 'name' => 'Modello', 'id_feature_value' => 21, 'value' => 'Felpa'],
                ],
                'attributes' => ['Taglia' => ['S', 'M', 'L'], 'Colore' => ['Blu']],
                'images' => [['id' => 1, 'url' => 'https://example.test/img/1.jpg']],
                'texts' => [
                    'name' => 'FELPA REG HOODIE LOGO',
                    'description_short' => 'FELPA REG HOODIE LOGO',
                    'description' => '',
                    'meta_title' => 'Felpa Marca Prova',
                    'meta_description' => '',
                    'link_rewrite' => 'felpa-reg-hoodie-logo',
                ],
            ],
            'snapshot_hash' => hash('sha256', $reference),
            'is_active_on_shop' => true,
            'attempt' => 1,
            'detected_at' => now(),
            'last_event_at' => now(),
        ];
    }

    public function status(ProductStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }
}
