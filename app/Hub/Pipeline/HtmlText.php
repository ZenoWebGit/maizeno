<?php

namespace App\Hub\Pipeline;

/**
 * Reads the texts written on a shop as plain lines, the way a person sees them.
 */
class HtmlText
{
    /**
     * One entry per visible line: paragraphs, line breaks and list items each start a new one.
     *
     * @return list<string>
     */
    public function lines(string $html, bool $keepBold = false): array
    {
        $text = (string) preg_replace('#<\s*br\s*/?\s*>|</\s*(p|li|div|tr|h[1-6])\s*>#i', "\n", $html);

        if ($keepBold) {
            $text = (string) preg_replace('#<\s*(/?)\s*(?:strong|b)(?:\s[^>]*)?>#i', '<$1strong>', $text);
        }

        $text = html_entity_decode(strip_tags($text, $keepBold ? '<strong>' : null), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $lines = [];

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $line = trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $line));
            $line = trim((string) preg_replace('/^[-–•·*]\s+/u', '', $line));

            if ($line !== '') {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    /**
     * The same text with a blank line between paragraphs.
     */
    public function paragraphs(string $html, bool $keepBold = false): string
    {
        return implode("\n\n", $this->lines($html, $keepBold));
    }
}
