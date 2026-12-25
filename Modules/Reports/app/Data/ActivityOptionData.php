<?php

declare(strict_types=1);

namespace Modules\Reports\Data;

use Spatie\LaravelData\Data;

/**
 * An assignment or quiz of a course that students can hand in.
 */
final class ActivityOptionData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $type,
        public readonly string $title,
        public readonly ?string $dueAt,
        /** Whether its date has passed. */
        public readonly bool $isDue,
        /** Students who haven't handed it in. */
        public readonly int $missing,
    ) {}
}
