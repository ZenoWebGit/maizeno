<?php

namespace Database\Factories;

use App\Models\Proposal;
use App\Models\TrackedProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Proposal>
 */
class ProposalFactory extends Factory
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
            'version' => 1,
            'fields' => [
                'name' => 'Felpa uomo con cappuccio e logo AB1C234567',
                'summary_lines' => [
                    'Composizione: 80% cotone, 20% poliestere',
                    'Peso invernale, interno in felpa',
                    'Cappuccio con coulisse',
                    'Tasca a marsupio',
                    'Vestibilità regolare',
                ],
                'description' => 'La <strong>felpa uomo con cappuccio e logo Marca Prova</strong> accompagna le giornate fredde. '.str_repeat('Una felpa pensata per accompagnare le giornate fredde con comodità. ', 13),
                'meta_description' => 'Felpa uomo Marca Prova con cappuccio e logo: comoda, calda e facile da abbinare. Scoprila ora nello shop online e scegli la tua.',
                'secondary_category_ids' => [],
            ],
            'facts' => [],
            'doubts' => [],
            'issues' => [],
            'score' => 80,
            'reasons' => [],
        ];
    }
}
