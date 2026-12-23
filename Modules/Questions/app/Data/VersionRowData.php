<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Carbon\CarbonImmutable;
use Modules\Questions\Enums\VersionStatus;
use Spatie\LaravelData\Data;

/**
 * One line of a question's history.
 */
final class VersionRowData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly int $version,
        public readonly VersionStatus $status,
        public readonly string $name,
        public readonly ?string $author,
        public readonly bool $isUsed,
        public readonly CarbonImmutable $createdAt,
    ) {}
}
