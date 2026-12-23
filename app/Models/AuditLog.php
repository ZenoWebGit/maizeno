<?php

namespace App\Models;

use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['shop_id', 'tracked_product_id', 'user_id', 'action', 'details'])]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'details' => 'array',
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
     * @return BelongsTo<TrackedProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(TrackedProduct::class, 'tracked_product_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public static function record(string $action, ?Shop $shop = null, ?TrackedProduct $product = null, ?User $user = null, array $details = []): self
    {
        return self::query()->create([
            'shop_id' => $shop?->id ?? $product?->shop_id,
            'tracked_product_id' => $product?->id,
            'user_id' => $user?->id,
            'action' => $action,
            'details' => $details === [] ? null : $details,
        ]);
    }
}
