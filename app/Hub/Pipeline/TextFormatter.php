<?php

namespace App\Hub\Pipeline;

/**
 * Turns the structured fields of a proposal into the HTML written on the shop.
 * Every tag on the shop is written by this class. The only markup taken from the text
 * is the bold of the description, which the shop uses on the product name and the brand.
 */
class TextFormatter
{
    private const BOLD = '#<strong>(.*?)</strong>#isu';

    /**
     * Private-use characters that stand for the bold while every real tag is stripped and escaped.
     */
    private const BOLD_OPEN = "\u{E000}";

    private const BOLD_CLOSE = "\u{E001}";

    /**
     * @param  array<string, mixed>  $fields
     * @return array{name: string, description_short: string, description: string, meta_description: string}
     */
    public function toShopTexts(array $fields): array
    {
        return [
            'name' => $this->clean((string) ($fields['name'] ?? '')),
            'description_short' => $this->paragraphs($fields['summary_lines'] ?? []),
            'description' => $this->paragraphs(preg_split('/\R{2,}/', (string) ($fields['description'] ?? '')) ?: [], bold: true),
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
     * The text as a person reads it, without the bold marks.
     */
    public function plain(string $text): string
    {
        return trim(strip_tags($text));
    }

    /**
     * The phrases in bold, in the order they appear.
     *
     * @return list<string>
     */
    public function boldPhrases(string $text): array
    {
        preg_match_all(self::BOLD, $text, $matches);

        return array_values(array_filter(array_map($this->clean(...), $matches[1]), fn (string $phrase): bool => $phrase !== ''));
    }

    /**
     * @param  iterable<mixed>  $lines
     */
    private function paragraphs(iterable $lines, bool $bold = false): string
    {
        $html = '';

        foreach ($lines as $line) {
            $line = str_replace([self::BOLD_OPEN, self::BOLD_CLOSE], '', (string) $line);

            if ($bold) {
                $line = (string) preg_replace(self::BOLD, self::BOLD_OPEN.'$1'.self::BOLD_CLOSE, $line);
            }

            $line = $this->clean($line);

            if ($line !== '') {
                $html .= '<p>'.str_replace([self::BOLD_OPEN, self::BOLD_CLOSE], ['<strong>', '</strong>'], e($line)).'</p>';
            }
        }

        return $html;
    }

    private function clean(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strip_tags($value)));
    }
}
