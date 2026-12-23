<?php

namespace App\Hub\Claude;

final readonly class ClaudeRequest
{
    /**
     * @param  string  $system  Stable instructions: cached across products of the same shop.
     * @param  string  $user  Data of the single product.
     * @param  array<string, mixed>|null  $schema  JSON schema of the answer; null for free text.
     * @param  list<string>  $searchDomains  When not empty, web search is enabled and limited to these domains.
     * @param  string|null  $context  Material shared by many products, like the example sheets of a brand: sent after the instructions and cached on its own.
     */
    public function __construct(
        public string $step,
        public string $system,
        public string $user,
        public ?array $schema = null,
        public array $searchDomains = [],
        public ?string $context = null,
    ) {}
}
