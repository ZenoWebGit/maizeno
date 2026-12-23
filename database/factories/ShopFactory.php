<?php

namespace Database\Factories;

use App\Enums\AutonomyLevel;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Shop>
 */
class ShopFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $name = fake()->unique()->company(),
            'slug' => Str::slug($name),
            'platform' => 'prestashop',
            'base_url' => 'https://'.fake()->unique()->domainName(),
            'secret' => Str::random(48),
            'language_id' => 1,
            'autonomy_level' => AutonomyLevel::Simulation,
            'spec_feature_name' => 'Specifica Prodotto',
            'is_active' => true,
            'is_paused' => false,
            'rewrites_sheets' => true,
            'event_cursor' => 0,
        ];
    }

    public function level(AutonomyLevel $level): static
    {
        return $this->state(fn (array $attributes) => [
            'autonomy_level' => $level,
        ]);
    }
}
