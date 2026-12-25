<?php

declare(strict_types=1);

namespace Modules\Core\Contracts;

/**
 * Makes names and titles comparable, whatever keyboard they were typed on.
 *
 * Store fold() of what people may search in a column with a trigram index, and look there for each of the words().
 * The browser does the same in resources/js/lib/search.ts, and tests/search-text.json keeps the two equal.
 */
interface SearchText
{
    /**
     * Arabic and Kurdish look-alike letters, accents, vowel marks, case and digits become equal. Never shown to anyone.
     */
    public function fold(string $text): string;

    /**
     * The folded words that somebody typed. Empty when there is nothing to look for.
     *
     * @return list<string>
     */
    public function words(string $text): array;
}
