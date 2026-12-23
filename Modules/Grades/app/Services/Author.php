<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

/**
 * Who makes a change, as the grade history keeps it.
 */
final readonly class Author
{
    public function __construct(
        public ?int $userId,
        /** The role at that moment: a course role, "staff", or "system" when no person did it. */
        public string $role,
        /** Where the change came from, such as "gradebook" or "quiz". */
        public string $source,
        /** The same for every line of one change. */
        public string $requestId,
    ) {}
}
