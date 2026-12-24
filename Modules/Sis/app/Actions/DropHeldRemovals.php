<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Sis\Enums\SyncStatus;
use Modules\Sis\Models\PendingRemoval;
use Modules\Sis\Models\SyncRun;
use Modules\Sis\Queries\SyncRunQuery;

/**
 * Lets everyone keep their access. The next sync looks at the removals again.
 */
final readonly class DropHeldRemovals
{
    /**
     * @param  int|null  $runId  null for every sync that waits
     */
    public function handle(?int $runId = null): void
    {
        DB::transaction(function () use ($runId): void {
            $runs = SyncRun::query()->held()->when($runId !== null, fn (SyncRunQuery $query): SyncRunQuery => $query->whereKey($runId))->lockForUpdate()->pluck('id');

            PendingRemoval::query()->whereIn('run_id', $runs)->delete();
            SyncRun::query()->whereKey($runs)->update(['status' => SyncStatus::SucceededWithoutRemovals]);
        });
    }
}
