<?php

namespace App\Models;

use Database\Factories\CatalogExampleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A sheet already written on the shop, kept as a model of tone and structure.
 */
#[Fillable(['shop_id', 'external_id', 'reference', 'brand', 'type', 'name', 'summary_lines', 'summary_html', 'description', 'description_html', 'meta_description', 'has_full_description', 'category_external_ids', 'is_active_on_shop', 'created_on_shop_at'])]
class CatalogExample extends Model
{
    /** @use HasFactory<CatalogExampleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'summary_lines' => 'array',
            'category_external_ids' => 'array',
            'has_full_description' => 'boolean',
            'is_active_on_shop' => 'boolean',
            'created_on_shop_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Shop, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
