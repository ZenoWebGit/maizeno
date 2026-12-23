<?php

namespace App\Models;

use App\Enums\CategoryLabel;
use Database\Factories\ShopCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['shop_id', 'external_id', 'parent_external_id', 'name', 'path', 'label', 'is_active', 'catalog_sheets_count'])]
class ShopCategory extends Model
{
    /** @use HasFactory<ShopCategoryFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'label' => CategoryLabel::class,
            'is_active' => 'boolean',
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
