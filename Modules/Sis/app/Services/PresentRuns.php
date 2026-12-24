<?php

declare(strict_types=1);

namespace Modules\Sis\Services;

use Modules\Sis\Data\RunRowData;
use Modules\Sis\Models\SyncRun;
use Modules\Users\Contracts\UserDirectory;

final readonly class PresentRuns
{
    public function __construct(private UserDirectory $users) {}

    /**
     * @param  list<SyncRun>  $runs
     * @return list<RunRowData>
     */
    public function rows(array $runs): array
    {
        $people = $this->users->findMany(array_values(array_filter(array_map(fn (SyncRun $run): ?int => $run->triggered_by, $runs), is_int(...))));

        return array_map(fn (SyncRun $run): RunRowData => new RunRowData(
            id: $run->id,
            status: $run->status,
            trigger: $run->trigger,
            startedBy: $people[$run->triggered_by ?? 0]->name ?? null,
            queuedAt: $run->queued_at->toIso8601String(),
            finishedAt: $run->finished_at?->toIso8601String(),
            failure: $run->error,
            counts: $run->counts,
            changeCount: array_sum(array_map(array_sum(...), $run->counts)),
        ), $runs);
    }
}
