<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Quizzes\Enums\RegradeStatus;
use Modules\Quizzes\Jobs\RunApplyRegrade;
use Modules\Quizzes\Models\Regrade;

/**
 * The teacher has seen the numbers and wants them. A second click does nothing.
 */
final readonly class ConfirmRegrade
{
    /**
     * @param  int  $checks  which calculation the teacher was looking at
     *
     * @throws ValidationException when the numbers were calculated again meanwhile, or somebody dropped the regrade
     */
    public function handle(int $regradeId, int $checks, int $userId): void
    {
        DB::transaction(function () use ($regradeId, $checks, $userId): void {
            $regrade = Regrade::query()->lockForUpdate()->findOrFail($regradeId);

            if ($regrade->status === RegradeStatus::Applying || $regrade->status === RegradeStatus::Applied) {
                return;
            }

            if ($regrade->status !== RegradeStatus::Ready || $regrade->checks !== $checks) {
                throw ValidationException::withMessages(['regrade' => __('quizzes.regrade.look_again')]);
            }

            $regrade->update(['status' => RegradeStatus::Applying, 'confirmed_by' => $userId]);
            dispatch(new RunApplyRegrade($regrade->id))->afterCommit();
        });
    }
}
