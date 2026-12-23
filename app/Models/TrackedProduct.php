<?php

namespace App\Models;

use App\Enums\ProductStatus;
use Database\Factories\TrackedProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['shop_id', 'external_id', 'reference', 'brand', 'status', 'snapshot', 'snapshot_hash', 'approved_fields_hash', 'is_active_on_shop', 'score', 'reasons', 'needs_garment_check', 'attempt', 'detected_at', 'last_event_at', 'collected_at', 'processed_at', 'approved_at', 'approved_by'])]
class TrackedProduct extends Model
{
    /** @use HasFactory<TrackedProductFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'snapshot' => 'array',
            'reasons' => 'array',
            'is_active_on_shop' => 'boolean',
            'needs_garment_check' => 'boolean',
            'detected_at' => 'datetime',
            'collected_at' => 'datetime',
            'last_event_at' => 'datetime',
            'processed_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Shop, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * @return HasMany<ProductRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(ProductRun::class);
    }

    /**
     * @return HasMany<Proposal, $this>
     */
    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class);
    }

    /**
     * @return HasOne<Proposal, $this>
     */
    public function latestProposal(): HasOne
    {
        return $this->hasOne(Proposal::class)->latestOfMany('version');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rawName(): ?string
    {
        return data_get($this->snapshot, 'texts.name');
    }

    public function firstImageUrl(): ?string
    {
        return data_get($this->snapshot, 'images.0.url');
    }

    public function idempotencyKey(): string
    {
        return $this->id.':'.($this->snapshot_hash ?? 'none').':'.$this->attempt;
    }
}
