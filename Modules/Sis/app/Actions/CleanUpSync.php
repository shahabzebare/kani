<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Modules\Sis\Models\PendingRemoval;
use Modules\Sis\Models\SyncChangeRecord;

/**
 * Drops removals that nobody approved in time, and old lines of the change log.
 */
final readonly class CleanUpSync
{
    public function __construct(private DropHeldRemovals $dropHeld) {}

    public function handle(): void
    {
        foreach (PendingRemoval::query()->where('expires_at', '<=', now())->distinct()->pluck('run_id') as $runId) {
            if (is_int($runId)) {
                $this->dropHeld->handle($runId);
            }
        }

        // Left behind by approved removals that failed.
        PendingRemoval::query()->where('expires_at', '<=', now())->delete();

        SyncChangeRecord::query()->where('created_at', '<', now()->subDays(config()->integer('sis.days_to_keep_changes')))->delete();
    }
}
