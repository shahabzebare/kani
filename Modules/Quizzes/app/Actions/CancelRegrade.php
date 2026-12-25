<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Enums\RegradeStatus;
use Modules\Quizzes\Models\Regrade;

/**
 * Drops a regrade that nobody has confirmed.
 */
final readonly class CancelRegrade
{
    public function handle(int $regradeId): void
    {
        DB::transaction(fn (): ?bool => Regrade::query()->inStatus(RegradeStatus::Checking, RegradeStatus::Ready)
            ->lockForUpdate()->find($regradeId)?->update(['status' => RegradeStatus::Cancelled]));
    }
}
