<?php

namespace App\Hub\Claude;

final readonly class ClaudeResponse
{
    /**
     * @param  array<string, mixed>|null  $data  Decoded answer when a schema was requested.
     */
    public function __construct(
        public string $text,
        public ?array $data,
        public string $model,
        public int $inputTokens,
        public int $outputTokens,
        public int $searches = 0,
    ) {}
}
