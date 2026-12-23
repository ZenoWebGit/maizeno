<?php

namespace App\Hub\Review;

use App\Enums\ProductStatus;
use App\Enums\ReviewAction;
use App\Hub\Connectors\ConnectorFactory;
use App\Hub\Pipeline\ProposalChecker;
use App\Hub\Pipeline\TextFormatter;
use App\Jobs\ProcessProduct;
use App\Models\AuditLog;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Shop;
use App\Models\TrackedProduct;
use App\Models\User;

/**
 * Everything that happens to a proposal after it has been written:
 * delivery to the shop according to the autonomy level, and the reviewer's actions.
 */
class ReviewService
{
    public const EDITABLE_FIELDS = ['name', 'summary_lines', 'description', 'meta_description', 'secondary_category_ids'];

    public function __construct(
        private readonly ConnectorFactory $connectors,
        private readonly TextFormatter $formatter,
        private readonly ProposalChecker $checker,
    ) {}

    /**
     * Called by the pipeline when a proposal is ready.
     */
    public function deliver(Proposal $proposal): void
    {
        $product = $proposal->product;
        $level = $product->shop->levelForBrand($product->brand);

        if (! $level->writesToShop()) {
            // Simulation: the proposal stays in the console and the shop is not touched.
            return;
        }

        $this->writeToShop($proposal);
        $product->update(['status' => ProductStatus::InReview]);

        if (! $level->canActivateWithoutReview() || ! $this->eligibleForAutoActivation($proposal, $level->value)) {
            return;
        }

        $this->activate($product, 'approvato');
        $this->markApproved($product, null);

        $proposal->reviews()->create(['action' => ReviewAction::AutoApproved]);
        AuditLog::record('auto_approved', product: $product, details: ['proposal' => $proposal->id, 'score' => $proposal->score]);
    }

    /**
     * @param  array<string, mixed>  $editedFields
     */
    public function approve(Proposal $proposal, User $user, array $editedFields, bool $activate, ?int $secondsSpent = null): Review
    {
        $product = $proposal->product;
        $shop = $product->shop;

        $final = [...$proposal->fields, ...array_intersect_key($editedFields, array_flip(self::EDITABLE_FIELDS))];
        $changes = $this->diff($proposal->fields, $final);

        if ($changes !== []) {
            $proposal->update([
                'fields' => $final,
                'issues' => $this->checker->check($product, $final, $proposal->facts ?? []),
            ]);
        }

        if ($shop->autonomy_level->writesToShop()) {
            $this->writeToShop($proposal);

            if ($activate) {
                $this->activate($product, 'approvato');
            } else {
                $this->connectors->for($shop)->setState($product->external_id, null, 'approvato');
            }
        }

        $this->markApproved($product, $user);

        $review = $proposal->reviews()->create([
            'user_id' => $user->id,
            'action' => $activate && $shop->autonomy_level->writesToShop() ? ReviewAction::Approved : ReviewAction::ApprovedWithoutActivation,
            'changes' => $changes === [] ? null : $changes,
            'seconds_spent' => $secondsSpent,
        ]);

        AuditLog::record('approved', product: $product, user: $user, details: [
            'proposal' => $proposal->id,
            'changed_fields' => array_keys($changes),
            'written_to_shop' => $shop->autonomy_level->writesToShop(),
            'activated' => $activate && $shop->autonomy_level->writesToShop(),
        ]);

        return $review;
    }

    public function sendBack(Proposal $proposal, User $user, string $note, ?int $secondsSpent = null): Review
    {
        $product = $proposal->product;

        $review = $proposal->reviews()->create([
            'user_id' => $user->id,
            'action' => ReviewAction::SentBack,
            'note' => $note,
            'seconds_spent' => $secondsSpent,
        ]);

        AuditLog::record('sent_back', product: $product, user: $user, details: ['proposal' => $proposal->id]);

        $this->requeue($product, $note);

        return $review;
    }

    public function restore(TrackedProduct $product, User $user): void
    {
        if ($product->shop->autonomy_level->writesToShop()) {
            $this->connectors->for($product->shop)->restore($product->external_id);
        }

        $product->update(['status' => ProductStatus::Excluded, 'approved_fields_hash' => null]);

        $product->latestProposal?->reviews()->create(['user_id' => $user->id, 'action' => ReviewAction::Restored]);
        AuditLog::record('restored', product: $product, user: $user);
    }

    public function processNow(TrackedProduct $product, User $user): void
    {
        AuditLog::record('process_requested', product: $product, user: $user);

        $this->requeue($product, null);
    }

    private function requeue(TrackedProduct $product, ?string $note): void
    {
        $product->update([
            'status' => ProductStatus::Queued,
            'attempt' => $product->runs()->exists() ? $product->attempt + 1 : $product->attempt,
        ]);

        ProcessProduct::dispatch($product->id, $note);
    }

    private function writeToShop(Proposal $proposal): void
    {
        $product = $proposal->product;
        $shop = $product->shop;
        $texts = $this->formatter->toShopTexts($proposal->fields);
        $categoryIds = array_map(intval(...), $proposal->fields['secondary_category_ids'] ?? []);

        $result = $this->connectors->for($shop)->apply(
            $product->external_id,
            "proposal-{$proposal->id}-".substr($this->formatter->fingerprint($texts), 0, 12),
            $texts,
            $categoryIds,
            $this->specFeatureValues($shop, $categoryIds),
        );

        $proposal->update(['applied_at' => now()]);
        $product->update(['approved_fields_hash' => $result['fields_hash'] ?? null]);

        AuditLog::record('written_to_shop', product: $product, details: ['proposal' => $proposal->id]);
    }

    private function activate(TrackedProduct $product, string $reviewState): void
    {
        $this->connectors->for($product->shop)->setState($product->external_id, true, $reviewState);

        $product->update(['is_active_on_shop' => true]);
    }

    private function markApproved(TrackedProduct $product, ?User $user): void
    {
        $product->update([
            'status' => ProductStatus::Approved,
            'approved_at' => now(),
            'approved_by' => $user?->id,
        ]);
    }

    private function eligibleForAutoActivation(Proposal $proposal, int $level): bool
    {
        if (($proposal->doubts ?? []) !== [] || $proposal->hasBlockingIssues()) {
            return false;
        }

        if ($level >= 3) {
            return true;
        }

        return ($proposal->issues ?? []) === [] && $proposal->score >= config('hub.autonomy.auto_activation_score');
    }

    /**
     * The "product spec" feature repeats the names of the stable secondary categories:
     * only values that already exist on the shop are attached, none is created.
     *
     * @param  list<int>  $categoryIds
     * @return list<array{id_feature: int, id_feature_value: int}>
     */
    private function specFeatureValues(Shop $shop, array $categoryIds): array
    {
        if (blank($shop->spec_feature_name) || $categoryIds === []) {
            return [];
        }

        $feature = collect($shop->feature_dictionary ?? [])
            ->first(fn (array $feature): bool => mb_strtolower((string) ($feature['name'] ?? '')) === mb_strtolower($shop->spec_feature_name));

        if ($feature === null) {
            return [];
        }

        $names = $shop->categories()->whereIn('external_id', $categoryIds)->pluck('name')
            ->map(fn (string $name): string => mb_strtolower($name))
            ->all();

        return collect($feature['values'] ?? [])
            ->filter(fn (array $value): bool => in_array(mb_strtolower((string) ($value['value'] ?? '')), $names, true))
            ->map(fn (array $value): array => ['id_feature' => (int) $feature['id'], 'id_feature_value' => (int) $value['id']])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, array{from: mixed, to: mixed}>
     */
    private function diff(array $before, array $after): array
    {
        $changes = [];

        foreach (self::EDITABLE_FIELDS as $field) {
            if (($before[$field] ?? null) !== ($after[$field] ?? null)) {
                $changes[$field] = ['from' => $before[$field] ?? null, 'to' => $after[$field] ?? null];
            }
        }

        return $changes;
    }
}
