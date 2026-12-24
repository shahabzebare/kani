<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Sis\Enums\SyncFailure;
use Modules\Sis\Enums\SyncStatus;
use Modules\Sis\Models\SisConnection;
use Modules\Sis\Models\SyncRun;

final readonly class FailSync
{
    public function handle(int $runId, SyncFailure $reason): void
    {
        DB::transaction(function () use ($runId, $reason): void {
            $failed = SyncRun::query()->whereKey($runId)->active()->update(['status' => SyncStatus::Failed, 'error' => $reason, 'finished_at' => now()]);

            if ($failed === 1) {
                SisConnection::query()->increment('consecutive_failures');
            }
        });
    }
}
