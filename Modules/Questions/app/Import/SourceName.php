<?php

declare(strict_types=1);

namespace Modules\Questions\Import;

/**
 * Names are plain text on one line. Marks that change the direction of what follows would garble the lists they are in.
 */
final readonly class SourceName
{
    public static function clean(string $name): string
    {
        $name = (string) preg_replace('/[\x{200E}\x{200F}\x{061C}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $name);

        return mb_trim((string) preg_replace('/\s+/u', ' ', $name));
    }
}
