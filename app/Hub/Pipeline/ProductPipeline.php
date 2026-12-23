<?php

namespace App\Hub\Pipeline;

use App\Enums\ProductStatus;
use App\Enums\RunStatus;
use App\Hub\Claude\ClaudeException;
use App\Hub\Claude\ClaudeGateway;
use App\Hub\Claude\ClaudeRequest;
use App\Hub\Claude\ClaudeResponse;
use App\Hub\Claude\TokenBudget;
use App\Hub\Connectors\ConnectorFactory;
use App\Hub\Review\ReviewService;
use App\Models\AuditLog;
use App\Models\BrandSheet;
use App\Models\ProductRun;
use App\Models\Proposal;
use App\Models\TrackedProduct;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

/**
 * The chain that produces a product sheet. The order of the steps is decided
 * here, by code: the model only fills the single steps.
 */
class ProductPipeline
{
    public function __construct(
        private readonly ClaudeGateway $claude,
        private readonly ConnectorFactory $connectors,
        private readonly PromptBuilder $prompts,
        private readonly ProposalChecker $checker,
        private readonly TokenBudget $budget,
        private readonly ReviewService $reviews,
    ) {}

    /**
     * @throws ClaudeException
     */
    public function run(TrackedProduct $product, ?string $note = null): ?Proposal
    {
        $shop = $product->shop;

        $this->budget->ensureAvailable($shop);
        $this->refreshSnapshot($product);

        $run = ProductRun::query()->firstOrCreate(
            ['idempotency_key' => $product->idempotencyKey()],
            ['tracked_product_id' => $product->id, 'status' => RunStatus::Running, 'note' => $note, 'started_at' => now()],
        );

        if ($run->status === RunStatus::Completed) {
            // Same product, same data, same attempt: nothing to do twice.
            return $product->latestProposal;
        }

        $run->update(['status' => RunStatus::Running, 'error' => null, 'started_at' => now()]);
        $product->update(['status' => ProductStatus::Processing]);

        try {
            $proposal = $this->produce($product, $run, $note);
        } catch (Throwable $exception) {
            $run->update(['status' => RunStatus::Failed, 'error' => Str::limit($exception->getMessage(), 2000), 'finished_at' => now()]);
            $product->update(['status' => ProductStatus::Error]);

            throw $exception;
        }

        $run->update([
            'status' => RunStatus::Completed,
            'finished_at' => now(),
            'input_tokens' => $run->steps()->sum('input_tokens'),
            'output_tokens' => $run->steps()->sum('output_tokens'),
        ]);

        $this->reviews->deliver($proposal);

        return $proposal;
    }

    private function refreshSnapshot(TrackedProduct $product): void
    {
        $snapshot = $this->connectors->for($product->shop)->product($product->external_id);

        $product->update([
            'snapshot' => $snapshot,
            'snapshot_hash' => hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR)),
            'reference' => $snapshot['reference'] ?? $product->reference,
            'brand' => data_get($snapshot, 'brand.name', $product->brand),
            'is_active_on_shop' => isset($snapshot['active']) ? (bool) $snapshot['active'] : $product->is_active_on_shop,
        ]);
    }

    private function produce(TrackedProduct $product, ProductRun $run, ?string $note): Proposal
    {
        $shop = $product->shop;
        $sheet = $shop->brandSheets()->where('name', $product->brand)->first();
        $promptVersion = $this->prompts->styleGuide($shop)['version'];

        $facts = $this->research($product, $run, $sheet);

        $written = $this->step($run, 'write', $promptVersion, new ClaudeRequest(
            step: 'write',
            system: $this->prompts->writeSystem($shop),
            user: $this->prompts->writeUser($product, $facts, $sheet, $note),
            schema: $this->prompts->writeSchema(),
        ));

        $fields = $this->validated($written->data, [
            'name' => ['required', 'string'],
            'summary_lines' => ['present', 'array'],
            'summary_lines.*' => ['string'],
            'description' => ['required', 'string'],
            'meta_description' => ['required', 'string'],
            'secondary_category_ids' => ['present', 'array'],
            'secondary_category_ids.*' => ['integer'],
            'doubts' => ['present', 'array'],
            'doubts.*.question' => ['required', 'string'],
            'doubts.*.topic' => ['required', 'string'],
        ], 'write');

        $doubts = array_values($fields['doubts']);
        unset($fields['doubts']);
        $fields['secondary_category_ids'] = array_values(array_unique(array_map(intval(...), $fields['secondary_category_ids'])));

        $issues = $this->checker->check($product, $fields, $facts);

        $evaluation = $this->step($run, 'evaluate', $promptVersion, new ClaudeRequest(
            step: 'evaluate',
            system: $this->prompts->evaluateSystem($shop),
            user: $this->prompts->evaluateUser($product, $fields, $facts, $issues),
            schema: $this->prompts->evaluateSchema(),
        ));

        $evaluated = $this->validated($evaluation->data, [
            'score' => ['required', 'integer'],
            'reasons' => ['present', 'array'],
            'reasons.*' => ['string'],
        ], 'evaluate');

        $score = max(0, min(100, (int) $evaluated['score']));
        $reasons = array_values(array_unique([...array_column($issues, 'message'), ...$evaluated['reasons']]));

        $needsGarmentCheck = collect($doubts)->contains(fn (array $doubt): bool => in_array($doubt['topic'], ['composition', 'weight', 'padding'], true))
            || collect($issues)->contains(fn (array $issue): bool => $issue['code'] === 'composition_missing');

        $proposal = $product->proposals()->create([
            'product_run_id' => $run->id,
            'version' => ((int) $product->proposals()->max('version')) + 1,
            'fields' => $fields,
            'facts' => $facts,
            'doubts' => $doubts,
            'issues' => $issues,
            'score' => $score,
            'reasons' => $reasons,
        ]);

        $product->update([
            'status' => ProductStatus::ProposalReady,
            'score' => $score,
            'reasons' => $reasons,
            'needs_garment_check' => $needsGarmentCheck,
            'processed_at' => now(),
        ]);

        return $proposal;
    }

    /**
     * Looks for the official page and keeps only facts that carry a source on an allowed domain.
     *
     * @return list<array<string, mixed>>
     */
    private function research(TrackedProduct $product, ProductRun $run, ?BrandSheet $sheet): array
    {
        $domains = $sheet?->searchableDomains() ?? [];

        if ($domains === [] || blank($product->reference)) {
            AuditLog::record('research_skipped', product: $product, details: ['reason' => $domains === [] ? 'no_domains' : 'no_reference']);

            return [];
        }

        $notes = $this->step($run, 'research', null, new ClaudeRequest(
            step: 'research',
            system: $this->prompts->researchSystem(),
            user: $this->prompts->researchUser($product, $sheet),
            searchDomains: $domains,
        ));

        $extracted = $this->step($run, 'facts', null, new ClaudeRequest(
            step: 'facts',
            system: $this->prompts->factsSystem(),
            user: $notes->text,
            schema: $this->prompts->factsSchema(),
        ));

        $data = $this->validated($extracted->data, [
            'facts' => ['present', 'array'],
            'facts.*.key' => ['required', 'string'],
            'facts.*.value' => ['required', 'string'],
            'facts.*.source_url' => ['required', 'string'],
            'facts.*.certainty' => ['required', 'string'],
        ], 'facts');

        return collect($data['facts'])
            ->filter(fn (array $fact): bool => in_array($fact['key'], PromptBuilder::FACT_KEYS, true) && $this->isAllowedSource($fact['source_url'], $domains))
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $domains
     */
    private function isAllowedSource(string $url, array $domains): bool
    {
        $host = Str::lower((string) parse_url($url, PHP_URL_HOST));

        if ($host === '' || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
            return false;
        }

        foreach ($domains as $domain) {
            $domain = Str::lower(Str::before($domain, '/'));

            if ($host === $domain || Str::endsWith($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    private function step(ProductRun $run, string $name, ?int $promptVersion, ClaudeRequest $request): ClaudeResponse
    {
        $startedAt = microtime(true);
        $step = $run->steps()->create([
            'name' => $name,
            'status' => 'running',
            'prompt_version' => $promptVersion,
            'input' => ['user' => $request->user, 'search_domains' => $request->searchDomains],
        ]);

        try {
            $response = $this->claude->send($request);
        } catch (Throwable $exception) {
            $step->update([
                'status' => 'failed',
                'error' => Str::limit($exception->getMessage(), 2000),
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);

            throw $exception;
        }

        $step->update([
            'status' => 'completed',
            'model' => $response->model,
            'output' => $response->data ?? ['text' => $response->text],
            'input_tokens' => $response->inputTokens,
            'output_tokens' => $response->outputTokens,
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
        ]);

        return $response;
    }

    /**
     * The API does not guarantee the schema on this model: the answer is checked here before use.
     *
     * @param  array<string, mixed>|null  $data
     * @param  array<string, list<string>>  $rules
     * @return array<string, mixed>
     */
    private function validated(?array $data, array $rules, string $step): array
    {
        $validator = Validator::make($data ?? [], $rules);

        if ($validator->fails()) {
            throw new ClaudeException("Risposta non conforme al passo {$step}: ".$validator->errors()->first());
        }

        return $validator->validated();
    }
}
