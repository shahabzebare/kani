<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Enums\RegradeStatus;
use Modules\Quizzes\Jobs\RunApplyRegrade;
use Modules\Quizzes\Jobs\RunCheckRegrade;
use Modules\Quizzes\Jobs\RunGradeAttempt;
use Modules\Quizzes\Jobs\RunSendMarks;
use Modules\Quizzes\Jobs\RunSubmitAttempt;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Regrade;

/**
 * Finds work that was lost with Redis or a worker. PostgreSQL knows what is unfinished, so nothing depends on a queue.
 */
final readonly class RecoverAttempts
{
    private const int AT_ONCE = 1000;

    /** Longer than any grace after a deadline, so SweepDeadlines had its turn. */
    private const int PATIENCE_SECONDS = 120;

    public function handle(): void
    {
        $before = now()->subSeconds(self::PATIENCE_SECONDS);

        foreach (Attempt::query()->open()->where('deadline_at', '<', $before)->oldest('deadline_at')->limit(self::AT_ONCE)->ids() as $id) {
            dispatch(new RunSubmitAttempt($id));
        }

        foreach (Attempt::query()->where('state', AttemptState::Submitted)->where('submit_received_at', '<', $before)->oldest('submit_received_at')->limit(self::AT_ONCE)->ids() as $id) {
            dispatch(new RunGradeAttempt($id));
        }

        foreach (Attempt::query()->toSend()->quizIds() as $quizId) {
            dispatch(new RunSendMarks($quizId));
        }

        foreach (Regrade::query()->inStatus(RegradeStatus::Checking, RegradeStatus::Applying)->where('updated_at', '<', $before)->get(['id', 'status']) as $regrade) {
            dispatch($regrade->status === RegradeStatus::Checking ? new RunCheckRegrade($regrade->id) : new RunApplyRegrade($regrade->id));
        }
    }
}
