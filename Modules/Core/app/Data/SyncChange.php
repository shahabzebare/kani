<?php

declare(strict_types=1);

namespace Modules\Core\Data;

use Modules\Core\Enums\SyncAction;

/**
 * One record the student system sync has changed.
 */
final readonly class SyncChange
{
    /**
     * @param  string  $externalId  the record's id in the student system
     * @param  array<string, mixed>|null  $before  only the columns that changed
     * @param  array<string, mixed>|null  $after
     */
    public function __construct(
        public SyncAction $action,
        public int $subjectId,
        public string $externalId,
        public ?array $before = null,
        public ?array $after = null,
    ) {}
}
