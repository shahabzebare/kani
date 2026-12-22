<?php

declare(strict_types=1);

namespace Modules\Files\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A file as other modules and the browser see it.
 */
final class FileData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly int $sizeBytes,
        public readonly string $mimeType,
        /** Browsers may show this type inside a page. Every other type is only downloaded. */
        public readonly bool $canPreview,
        public readonly string $url,
        public readonly CarbonImmutable $createdAt,
    ) {}
}
