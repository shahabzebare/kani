<?php

declare(strict_types=1);

namespace Modules\Core\Data;

/**
 * Access that the student system wants to take away. Nothing has happened yet: the sync first looks at all of them
 * together, because a broken answer looks like everybody leaving at once.
 */
final readonly class SyncLoss
{
    /**
     * @param  string  $externalId  the record's id in the student system
     * @param  string  $status  what the record becomes
     */
    public function __construct(
        public int $subjectId,
        public string $externalId,
        public string $status,
        public ?int $courseId = null,
    ) {}
}
