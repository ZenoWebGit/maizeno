<?php

namespace App\Models;

use Database\Factories\BrandSheetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['shop_id', 'name', 'official_domains', 'retailer_domains', 'notes', 'autonomy_level'])]
class BrandSheet extends Model
{
    /** @use HasFactory<BrandSheetFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'official_domains' => 'array',
            'retailer_domains' => 'array',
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
     * Domains the research step may search, official sources first.
     *
     * @return list<string>
     */
    public function searchableDomains(): array
    {
        return array_values(array_unique(array_filter([
            ...($this->official_domains ?? []),
            ...($this->retailer_domains ?? []),
        ])));
    }
}
