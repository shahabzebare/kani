<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use Modules\Sis\Enums\SyncFailure;
use Modules\Sis\Enums\SyncStatus;
use Modules\Sis\Enums\SyncTrigger;
use Spatie\LaravelData\Data;

final class RunRowData extends Data
{
    /**
     * @param  array<string, array<string, int>>  $counts  by SyncEntity, then by SyncAction
     */
    public function __construct(
        public readonly int $id,
        public readonly SyncStatus $status,
        public readonly SyncTrigger $trigger,
        /** Who pressed the button. */
        public readonly ?string $startedBy,
        public readonly string $queuedAt,
        public readonly ?string $finishedAt,
        public readonly ?SyncFailure $failure,
        public readonly array $counts,
        public readonly int $changeCount,
    ) {}
}
