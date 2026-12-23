<?php

namespace App\Models;

use Database\Factories\RunStepFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_run_id', 'name', 'status', 'model', 'prompt_version', 'input', 'output', 'input_tokens', 'output_tokens', 'duration_ms', 'error'])]
class RunStep extends Model
{
    /** @use HasFactory<RunStepFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'input' => 'array',
            'output' => 'array',
        ];
    }

    /**
     * @return BelongsTo<ProductRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(ProductRun::class, 'product_run_id');
    }
}
