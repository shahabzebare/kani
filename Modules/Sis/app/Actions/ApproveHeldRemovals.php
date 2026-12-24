<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Sis\Enums\SyncStatus;
use Modules\Sis\Jobs\RunHeldRemovalsJob;
use Modules\Sis\Models\SyncRun;

final readonly class ApproveHeldRemovals
{
    public function handle(int $runId, int $userId): void
    {
        try {
            $approved = DB::transaction(fn (): int => SyncRun::query()->whereKey($runId)->held()->update([
                'status' => SyncStatus::Running,
                'approved_by' => $userId,
                'approved_at' => now(),
                'started_at' => now(),
                'finished_at' => null,
            ]));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['removals' => __('sis.already_running')]);
        }

        throw_if($approved === 0, ValidationException::withMessages(['removals' => __('sis.no_longer_waiting')]));

        dispatch(new RunHeldRemovalsJob($runId));
    }
}
