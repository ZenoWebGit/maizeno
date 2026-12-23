<?php

namespace App\Models;

use Database\Factories\ProposalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tracked_product_id', 'product_run_id', 'version', 'fields', 'facts', 'doubts', 'issues', 'score', 'reasons', 'applied_at'])]
class Proposal extends Model
{
    /** @use HasFactory<ProposalFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fields' => 'array',
            'facts' => 'array',
            'doubts' => 'array',
            'issues' => 'array',
            'reasons' => 'array',
            'applied_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<TrackedProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(TrackedProduct::class, 'tracked_product_id');
    }

    /**
     * @return BelongsTo<ProductRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(ProductRun::class, 'product_run_id');
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function hasBlockingIssues(): bool
    {
        return collect($this->issues ?? [])->contains(fn (array $issue): bool => ($issue['severity'] ?? null) === 'blocking');
    }
}
