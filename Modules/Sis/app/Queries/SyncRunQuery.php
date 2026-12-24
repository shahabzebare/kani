<?php

declare(strict_types=1);

namespace Modules\Sis\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Sis\Enums\SyncStatus;
use Modules\Sis\Models\SyncRun;

/**
 * @extends Builder<SyncRun>
 */
final class SyncRunQuery extends Builder
{
    /**
     * Waiting for a worker or being worked on. The database allows only one of these.
     */
    public function active(): self
    {
        return $this->whereIn('status', [SyncStatus::Queued, SyncStatus::Running]);
    }

    public function held(): self
    {
        return $this->where('status', SyncStatus::HeldForApproval);
    }

    public function newestFirst(): self
    {
        return $this->latest('queued_at')->orderByDesc('id');
    }
}
