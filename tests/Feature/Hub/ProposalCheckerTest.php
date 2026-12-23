<?php

namespace Tests\Feature\Hub;

use App\Enums\CategoryLabel;
use App\Enums\ProductStatus;
use App\Hub\Pipeline\ProposalChecker;
use App\Hub\Pipeline\TextFormatter;
use App\Models\Proposal;
use App\Models\ShopCategory;
use App\Models\TrackedProduct;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProposalCheckerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const SOURCE = [['key' => 'composition', 'value' => '80% cotone, 20% poliestere', 'source_url' => 'https://example.com/p', 'certainty' => 'certain']];

    public function test_a_sheet_that_follows_the_rules_has_no_issues(): void
    {
        [$product, $fields] = $this->sheet();

        $this->assertSame([], app(ProposalChecker::class)->check($product, $fields, self::SOURCE));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  list<array<string, mixed>>  $facts
     */
    #[DataProvider('brokenSheets')]
    public function test_each_broken_rule_is_reported(array $overrides, array $facts, string $code, string $severity): void
    {
        [$product, $fields] = $this->sheet($overrides);

        $issue = collect(app(ProposalChecker::class)->check($product, $fields, $facts))->firstWhere('code', $code);

        $this->assertNotNull($issue, "Problema {$code} non segnalato.");
        $this->assertSame($severity, $issue['severity']);
    }

    /**
     * @return array<string, array{array<string, mixed>, list<array<string, mixed>>, string, string}>
     */
    public static function brokenSheets(): array
    {
        $weight = ['Composizione: 80% cotone, 20% poliestere', 'Peso invernale, interno in felpa', 'Cappuccio', 'Vestibilità regolare'];
        $sentence = 'Una felpa pensata per accompagnare le giornate fredde con comodità. ';

        return [
            'codice non in fondo' => [['name' => 'Felpa AB1C234567 uomo con cappuccio'], self::SOURCE, 'name_code_not_last', 'blocking'],
            'marca nel nome' => [['name' => 'Felpa Marca Prova uomo AB1C234567'], self::SOURCE, 'name_contains_brand', 'warning'],
            'nome in maiuscolo' => [['name' => 'FELPA REG HOODIE AB1C234567'], self::SOURCE, 'name_uppercase', 'blocking'],
            'nome troppo lungo' => [['name' => str_repeat('Felpa uomo ', 14).'AB1C234567'], self::SOURCE, 'name_too_long', 'blocking'],
            'poche righe' => [['summary_lines' => ['Composizione: 80% cotone, 20% poliestere', 'Cappuccio']], self::SOURCE, 'summary_line_count', 'warning'],
            'punto finale' => [['summary_lines' => ['Composizione: 80% cotone, 20% poliestere', 'Cappuccio.', 'Tasca', 'Vestibilità regolare']], self::SOURCE, 'summary_trailing_period', 'warning'],
            'composizione senza fonte' => [[], [], 'composition_without_source', 'blocking'],
            'composizione non prima' => [['summary_lines' => ['Cappuccio', 'Composizione: 80% cotone, 20% poliestere', 'Tasca', 'Vestibilità regolare']], self::SOURCE, 'composition_not_first', 'warning'],
            'composizione assente' => [['summary_lines' => ['Cappuccio', 'Tasca a marsupio', 'Logo ricamato', 'Vestibilità regolare']], [], 'composition_missing', 'warning'],
            'pesantezza senza fonte' => [['summary_lines' => $weight], self::SOURCE, 'weight_without_source', 'blocking'],
            'descrizione corta' => [['description' => 'Troppo breve.'], self::SOURCE, 'description_length', 'warning'],
            'meta descrizione corta' => [['meta_description' => 'Felpa uomo.'], self::SOURCE, 'meta_description_length', 'warning'],
            'grassetto assente' => [['description' => str_repeat($sentence, 14)], self::SOURCE, 'description_bold', 'warning'],
            'grassetto dopo la prima frase' => [['description' => 'Una felpa calda. La <strong>felpa uomo Marca Prova</strong> è comoda. '.str_repeat($sentence, 13)], self::SOURCE, 'description_bold', 'warning'],
            'grassetto senza marca' => [['description' => 'La <strong>felpa uomo con cappuccio</strong> è comoda. '.str_repeat($sentence, 13)], self::SOURCE, 'description_bold', 'warning'],
            'troppi grassetti' => [['description' => 'La <strong>felpa uomo Marca Prova</strong> è <strong>comoda</strong> e <strong>calda</strong>. '.str_repeat($sentence, 13)], self::SOURCE, 'description_bold_count', 'warning'],
            'troppi paragrafi' => [['description' => 'La <strong>felpa uomo Marca Prova</strong> è comoda.'."\n\n".str_repeat($sentence, 6)."\n\n".str_repeat($sentence, 7)], self::SOURCE, 'description_paragraphs', 'warning'],
            'parola ripetuta' => [['description' => 'Rinnova il guardaroba con la <strong>felpa uomo Marca Prova</strong>, da tenere nel guardaroba. '.str_repeat($sentence, 13)], self::SOURCE, 'description_overused_word', 'warning'],
            'codice nella descrizione' => [['description' => 'La <strong>felpa uomo Marca Prova ab1c234567</strong> è comoda. '.str_repeat($sentence, 13)], self::SOURCE, 'reference_in_text', 'blocking'],
            'codice nella meta descrizione' => [['meta_description' => 'Felpa uomo Marca Prova AB1C234567 con cappuccio e logo: comoda, calda e facile da abbinare. Scoprila ora e scegli la tua.'], self::SOURCE, 'reference_in_text', 'blocking'],
            'categoria promozionale' => [['secondary_category_ids' => [77]], self::SOURCE, 'category_not_assignable', 'blocking'],
            'categoria inesistente' => [['secondary_category_ids' => [999]], self::SOURCE, 'category_not_assignable', 'blocking'],
            'nessuna categoria' => [['secondary_category_ids' => []], self::SOURCE, 'no_secondary_category', 'warning'],
            'promessa non ammessa' => [['meta_description' => 'Felpa uomo Marca Prova con cappuccio: spedizione gratuita e reso facile per tutti, scopri subito il modello e scegli la tua taglia.'], self::SOURCE, 'forbidden_phrase', 'blocking'],
        ];
    }

    public function test_a_sourced_weight_fact_allows_the_weight_line(): void
    {
        [$product, $fields] = $this->sheet(['summary_lines' => ['Composizione: 80% cotone, 20% poliestere', 'Peso invernale, interno in felpa', 'Cappuccio', 'Vestibilità regolare']]);
        $facts = [...self::SOURCE, ['key' => 'weight', 'value' => 'Felpa garzata pesante', 'source_url' => 'https://example.com/p', 'certainty' => 'certain']];

        $this->assertSame([], app(ProposalChecker::class)->check($product, $fields, $facts));
    }

    public function test_a_promotional_default_category_is_reported(): void
    {
        [$product, $fields] = $this->sheet();
        $product->update(['snapshot' => [...$product->snapshot, 'default_category' => ['id' => 77, 'name' => 'Black Friday']]]);

        $codes = array_column(app(ProposalChecker::class)->check($product, $fields, self::SOURCE), 'code');

        $this->assertSame(['default_category_not_stable'], $codes);
    }

    public function test_a_description_too_close_to_an_approved_one_of_the_same_brand_is_reported(): void
    {
        [$product, $fields] = $this->sheet();
        $approved = TrackedProduct::factory()->for($product->shop)->status(ProductStatus::Approved)->create();
        Proposal::factory()->for($approved, 'product')->create(['fields' => ['description' => $fields['description']]]);

        $codes = array_column(app(ProposalChecker::class)->check($product, $fields, self::SOURCE), 'code');

        $this->assertSame(['description_same_opening', 'description_too_similar'], $codes);
    }

    public function test_texts_for_the_shop_use_only_paragraphs_and_escape_everything_else(): void
    {
        $texts = app(TextFormatter::class)->toShopTexts([
            'name' => "  Felpa <b>uomo</b>\n AB1  ",
            'summary_lines' => ['Composizione: <strong>100% cotone</strong>', '<script>alert(1)</script>Tasca & zip', ''],
            'description' => "La <strong>felpa & co</strong> è <STRONG class=\"x\">calda</STRONG>.\n\nSecondo <a href=\"x\">paragrafo</a>.",
            'meta_description' => 'Meta',
        ]);

        $this->assertSame('Felpa uomo AB1', $texts['name']);
        $this->assertSame('<p>Composizione: 100% cotone</p><p>alert(1)Tasca &amp; zip</p>', $texts['description_short']);
        $this->assertSame('<p>La <strong>felpa &amp; co</strong> è calda.</p><p>Secondo paragrafo.</p>', $texts['description']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{TrackedProduct, array<string, mixed>}
     */
    private function sheet(array $overrides = []): array
    {
        $product = TrackedProduct::factory()->create(['reference' => 'AB1C234567']);
        ShopCategory::factory()->for($product->shop)->label(CategoryLabel::Tree)->create(['external_id' => 10, 'name' => 'Felpa']);
        ShopCategory::factory()->for($product->shop)->label(CategoryLabel::Stable)->create(['external_id' => 44, 'name' => 'Felpa con cappuccio']);
        ShopCategory::factory()->for($product->shop)->label(CategoryLabel::Promotional)->create(['external_id' => 77, 'name' => 'Black Friday']);

        return [$product, [
            ...Proposal::factory()->make()->fields,
            'summary_lines' => ['Composizione: 80% cotone, 20% poliestere', 'Cappuccio con coulisse', 'Tasca a marsupio', 'Vestibilità regolare'],
            'secondary_category_ids' => [44],
            ...$overrides,
        ]];
    }
}
