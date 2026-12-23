<?php

namespace App\Hub\Pipeline;

/**
 * Turns the structured fields of a proposal into the HTML written on the shop.
 * The model never produces HTML: only this class does, with a fixed set of tags.
 */
class TextFormatter
{
    /**
     * @param  array<string, mixed>  $fields
     * @return array{name: string, description_short: string, description: string, meta_description: string}
     */
    public function toShopTexts(array $fields): array
    {
        return [
            'name' => $this->clean((string) ($fields['name'] ?? '')),
            'description_short' => $this->paragraphs($fields['summary_lines'] ?? []),
            'description' => $this->paragraphs(preg_split('/\R{2,}/', (string) ($fields['description'] ?? '')) ?: []),
            'meta_description' => $this->clean((string) ($fields['meta_description'] ?? '')),
        ];
    }

    /**
     * Fingerprint of the texts as written on the shop, to notice later overwrites.
     *
     * @param  array<string, string>  $texts
     */
    public function fingerprint(array $texts): string
    {
        return hash('sha256', implode("\n", [
            $texts['name'] ?? '',
            $texts['description_short'] ?? '',
            $texts['description'] ?? '',
            $texts['meta_description'] ?? '',
        ]));
    }

    /**
     * @param  iterable<mixed>  $lines
     */
    private function paragraphs(iterable $lines): string
    {
        $html = '';

        foreach ($lines as $line) {
            $line = $this->clean((string) $line);

            if ($line !== '') {
                $html .= '<p>'.e($line).'</p>';
            }
        }

        return $html;
    }

    private function clean(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strip_tags($value)));
    }
}
