<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Sis\Enums\SyncEntity;
use Modules\Sis\Enums\SyncStatus;
use Modules\Sis\Models\PendingRemoval;
use Modules\Sis\Models\SyncRun;
use Modules\Sis\Services\SyncJournal;

/**
 * Carries out the removals that a person has approved.
 */
final readonly class RunHeldRemovals
{
    public function __construct(private CarryOutRemovals $carryOut) {}

    public function handle(int $runId): void
    {
        DB::transaction(function () use ($runId): void {
            $run = SyncRun::query()->whereKey($runId)->where('status', SyncStatus::Running)->lockForUpdate()->first();

            if (! $run instanceof SyncRun) {
                return;
            }

            $journal = new SyncJournal($runId, $run->counts);

            $this->carryOut->handle(
                $journal,
                PendingRemoval::query()->losses($runId, SyncEntity::User),
                PendingRemoval::query()->losses($runId, SyncEntity::Membership),
            );

            PendingRemoval::query()->ofRun($runId)->delete();
            $run->update(['status' => SyncStatus::Succeeded, 'counts' => $journal->counts(), 'finished_at' => now()]);
        });
    }
}
