<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

/**
 * Counts words the way resources/js/countWords.ts does. tests/fixtures/word-counts.json keeps the two the same.
 */
final readonly class WordCounter
{
    public function count(?string $html): int
    {
        // Words in two paragraphs or table cells are never one word.
        $text = (string) preg_replace('~<br ?/?>|</(p|h[2-4]|li|blockquote|t[dh]|pre)>|<hr ?/?>~', ' ', $html ?? '');
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5);

        // The zero-width non-joiner is part of many Kurdish words, so it separates nothing.
        $words = preg_split('/[\p{Z}\p{Cc}\x{2013}\x{2014}]+/u', $text, flags: PREG_SPLIT_NO_EMPTY);

        return $words === false ? 0 : count($words);
    }
}
