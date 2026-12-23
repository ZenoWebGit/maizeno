<?php

namespace App\Models;

use App\Enums\RunStatus;
use Database\Factories\ProductRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tracked_product_id', 'idempotency_key', 'status', 'note', 'error', 'input_tokens', 'output_tokens', 'started_at', 'finished_at'])]
class ProductRun extends Model
{
    /** @use HasFactory<ProductRunFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RunStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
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
     * @return HasMany<RunStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(RunStep::class);
    }
}
