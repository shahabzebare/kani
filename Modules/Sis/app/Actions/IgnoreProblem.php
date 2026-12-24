<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Modules\Sis\Enums\ProblemStatus;
use Modules\Sis\Models\SyncProblemRecord;

final readonly class IgnoreProblem
{
    public function handle(int $problemId, bool $ignored, int $userId): void
    {
        SyncProblemRecord::query()->whereKey($problemId)->where('status', '<>', ProblemStatus::Resolved)->update([
            'status' => $ignored ? ProblemStatus::Ignored : ProblemStatus::Open,
            'resolved_by' => $ignored ? $userId : null,
        ]);
    }
}
