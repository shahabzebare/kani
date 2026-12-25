<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Enums\RegradeStatus;
use Modules\Quizzes\Models\Regrade;

/**
 * Gives up after several tries. A regrade is applied completely or not at all, so no mark has changed.
 */
final readonly class FailRegrade
{
    public function handle(int $regradeId): void
    {
        DB::transaction(fn (): ?bool => Regrade::query()->inStatus(RegradeStatus::Checking, RegradeStatus::Applying)
            ->lockForUpdate()->find($regradeId)?->update(['status' => RegradeStatus::Failed]));
    }
}
