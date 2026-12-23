<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * An item as other modules see it.
 */
final class ContentItemData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly int $courseId,
        public readonly int $sectionId,
        public readonly string $type,
        public readonly string $title,
        public readonly ?string $description,
        public readonly bool $showDescription,
        /** The item's own switch. Its section can still be hidden. */
        public readonly bool $isVisible,
        public readonly CarbonImmutable $updatedAt,
    ) {}
}
