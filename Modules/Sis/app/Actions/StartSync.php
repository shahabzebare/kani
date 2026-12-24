<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Sis\Enums\SyncFailure;
use Modules\Sis\Enums\SyncStatus;
use Modules\Sis\Enums\SyncTrigger;
use Modules\Sis\Jobs\RunSyncJob;
use Modules\Sis\Models\SisConnection;
use Modules\Sis\Models\SyncRun;

/**
 * Puts a sync in the queue, unless one is waiting or running already.
 */
final readonly class StartSync
{
    /** Longer than a job may take. After that its worker is gone. */
    private const int MINUTES_UNTIL_LOST = 75;

    /**
     * @param  int|null  $userId  who pressed the button
     */
    public function handle(SyncTrigger $trigger, ?int $userId = null): void
    {
        $connection = SisConnection::query()->current();

        if (! $connection instanceof SisConnection || $connection->paused) {
            throw ValidationException::withMessages(['sync' => __('sis.cannot_start')]);
        }

        SyncRun::query()->active()
            ->whereRaw('coalesce(started_at, queued_at) < ?', [now()->subMinutes(self::MINUTES_UNTIL_LOST)])
            ->update(['status' => SyncStatus::Failed, 'error' => SyncFailure::Interrupted, 'finished_at' => now()]);

        try {
            $run = DB::transaction(fn (): SyncRun => SyncRun::query()->create(['trigger' => $trigger, 'triggered_by' => $userId, 'queued_at' => now()]));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['sync' => __('sis.already_running')]);
        }

        dispatch(new RunSyncJob($run->id));
    }
}
