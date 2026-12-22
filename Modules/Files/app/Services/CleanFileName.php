<?php

declare(strict_types=1);

namespace Modules\Files\Services;

/**
 * Makes a name safe to save on any computer. Kurdish and Arabic letters stay as they are.
 */
final readonly class CleanFileName
{
    private const int MAX_LENGTH = 255;

    public function clean(string $name): string
    {
        $name = (string) normalizer_normalize(mb_scrub($name));
        $name = (string) preg_replace('/[\p{Cc}\\\\\/:*?"<>|]+/u', '', $name);
        $name = mb_trim(mb_ltrim($name, '. '));

        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $stem = $extension === '' ? $name : mb_substr($name, 0, -mb_strlen($extension) - 1);

        if ($stem === '') {
            $stem = 'file';
        }

        $extension = $extension === '' ? '' : '.'.mb_substr($extension, 0, 20);

        return mb_substr($stem, 0, self::MAX_LENGTH - mb_strlen($extension)).$extension;
    }
}
