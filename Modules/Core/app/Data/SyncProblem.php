<?php

declare(strict_types=1);

namespace Modules\Core\Data;

use Modules\Core\Enums\SyncProblemCode;

/**
 * Something the student system sync could not decide. The record keeps what it has in Kani.
 */
final readonly class SyncProblem
{
    /**
     * @param  string  $externalId  the record's id in the student system
     * @param  int|null  $subjectId  the record in Kani, when there is one
     * @param  array<string, string>  $details  what a person needs to find the cause
     */
    public function __construct(
        public SyncProblemCode $code,
        public string $externalId,
        public ?int $subjectId = null,
        public ?int $courseId = null,
        public array $details = [],
    ) {}
}
