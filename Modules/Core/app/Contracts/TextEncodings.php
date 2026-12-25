<?php

declare(strict_types=1);

namespace Modules\Core\Contracts;

use Modules\Core\Enums\TextEncoding;

/**
 * Reads text files that come from other programs, whatever their encoding.
 *
 * Old programs on Arabic Windows save as Windows-1256, and nothing in such a file says so. Then a person has to look at
 * the samples and choose.
 */
interface TextEncodings
{
    /**
     * Null when only a person can tell.
     */
    public function detect(string $path): ?TextEncoding;

    /**
     * The first lines with letters that differ, as each encoding shows them. The likeliest comes first.
     *
     * @return list<array{encoding: string, lines: list<string>}>
     */
    public function samples(string $path): array;

    /**
     * Writes a copy in UTF-8, without a byte order mark and without control characters.
     */
    public function convert(string $from, TextEncoding $encoding, string $to): void;
}
