<?php

namespace App\Models;

use App\Enums\AutonomyLevel;
use Database\Factories\ShopFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'slug', 'platform', 'base_url', 'admin_url', 'logo_url', 'secret', 'language_id', 'autonomy_level', 'spec_feature_name', 'knowledge_shop_id', 'is_active', 'is_paused', 'rewrites_sheets', 'event_cursor', 'daily_token_limit', 'feature_dictionary', 'last_polled_at', 'dictionaries_synced_at', 'catalog_imported_at', 'last_error'])]
#[Hidden(['secret'])]
class Shop extends Model
{
    /** @use HasFactory<ShopFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'secret' => 'encrypted',
            'autonomy_level' => AutonomyLevel::class,
            'is_active' => 'boolean',
            'is_paused' => 'boolean',
            'rewrites_sheets' => 'boolean',
            'feature_dictionary' => 'array',
            'last_polled_at' => 'datetime',
            'dictionaries_synced_at' => 'datetime',
            'catalog_imported_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<TrackedProduct, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(TrackedProduct::class);
    }

    /**
     * @return HasMany<ShopCategory, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(ShopCategory::class);
    }

    /**
     * @return HasMany<BrandSheet, $this>
     */
    public function brandSheets(): HasMany
    {
        return $this->hasMany(BrandSheet::class);
    }

    /**
     * @return HasMany<CatalogExample, $this>
     */
    public function catalogExamples(): HasMany
    {
        return $this->hasMany(CatalogExample::class);
    }

    /**
     * @return HasMany<PromptPack, $this>
     */
    public function promptPacks(): HasMany
    {
        return $this->hasMany(PromptPack::class);
    }

    /**
     * @return HasOne<PromptPack, $this>
     */
    public function activePromptPack(): HasOne
    {
        return $this->hasOne(PromptPack::class)->where('is_active', true)->latestOfMany('version');
    }

    /**
     * @return BelongsTo<Shop, $this>
     */
    public function knowledgeShop(): BelongsTo
    {
        return $this->belongsTo(self::class, 'knowledge_shop_id');
    }

    /**
     * The shop whose style guide, brand notes, category labels and example sheets are used to write
     * for this one. A test copy points to the real shop, so it writes as the real shop does.
     */
    public function knowledge(): self
    {
        return $this->knowledgeShop ?? $this;
    }

    /**
     * The categories as the knowledge shop labels them. When they come from another shop,
     * only the ones that exist on this shop too: an id is written here, so it must exist here.
     *
     * @return Builder<ShopCategory>
     */
    public function labelledCategories(): Builder
    {
        $knowledge = $this->knowledge();
        $query = ShopCategory::query()->where('shop_id', $knowledge->id);

        if ($knowledge->isNot($this)) {
            $query->whereIn('external_id', ShopCategory::query()
                ->select('external_id')
                ->where('shop_id', $this->id)
                ->where('is_active', true));
        }

        return $query;
    }

    public function hasSecret(): bool
    {
        return filled($this->secret);
    }

    public function canBePolled(): bool
    {
        return $this->is_active && ! $this->is_paused && $this->hasSecret();
    }

    public function levelForBrand(?string $brand): AutonomyLevel
    {
        if ($brand === null) {
            return $this->autonomy_level;
        }

        $override = $this->brandSheets()->where('name', $brand)->value('autonomy_level');

        if ($override === null) {
            return $this->autonomy_level;
        }

        // A brand can only be more cautious than the shop, never more autonomous.
        return AutonomyLevel::from(min((int) $override, $this->autonomy_level->value));
    }

    public function backOfficeProductUrl(int $externalId): ?string
    {
        if (blank($this->admin_url)) {
            return null;
        }

        return rtrim($this->admin_url, '/').'/index.php/sell/catalog/products/'.$externalId;
    }
}
