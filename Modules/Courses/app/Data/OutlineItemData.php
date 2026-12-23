<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Data;

final class OutlineItemData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $type,
        public readonly string $title,
        /** Only when the teacher shows it on the course page. */
        public readonly ?string $description,
        public readonly bool $isVisible,
        public readonly string $url,
        public readonly string $editUrl,
        public readonly ActivityFactsData $facts,
    ) {}
}
