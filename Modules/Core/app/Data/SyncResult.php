<?php

declare(strict_types=1);

namespace Modules\Core\Data;

/**
 * What came of handing a list of records from the student system to the module that owns them.
 */
final readonly class SyncResult
{
    /**
     * @param  list<SyncChange>  $changes
     * @param  list<SyncProblem>  $problems
     * @param  list<SyncLoss>  $losses
     */
    public function __construct(
        public array $changes = [],
        public array $problems = [],
        public array $losses = [],
    ) {}
}
