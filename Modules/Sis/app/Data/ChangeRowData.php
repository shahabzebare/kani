<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use Modules\Core\Enums\SyncAction;
use Modules\Sis\Enums\SyncEntity;
use Spatie\LaravelData\Data;

/**
 * One line of the change log.
 */
final class ChangeRowData extends Data
{
    /**
     * @param  list<array{field: string, before: string, after: string}>  $values
     */
    public function __construct(
        public readonly int $id,
        public readonly SyncEntity $entity,
        public readonly SyncAction $action,
        public readonly string $externalId,
        /** The person, unit or course. Null when it no longer exists. */
        public readonly ?string $name,
        /** For a course member: the course. */
        public readonly ?string $course,
        public readonly array $values,
    ) {}
}
