<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Jobs\RunGradeAttempt;
use Modules\Quizzes\Jobs\RunSendMarks;
use Modules\Quizzes\Jobs\RunSubmitAttempt;
use Modules\Quizzes\Models\Attempt;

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

        foreach (Attempt::query()->open()->where('deadline_at', '<', $before)->orderBy('deadline_at')->limit(self::AT_ONCE)->ids() as $id) {
            dispatch(new RunSubmitAttempt($id));
        }

        foreach (Attempt::query()->where('state', AttemptState::Submitted)->where('submit_received_at', '<', $before)->orderBy('submit_received_at')->limit(self::AT_ONCE)->ids() as $id) {
            dispatch(new RunGradeAttempt($id));
        }

        foreach (Attempt::query()->toSend()->distinct()->pluck('quiz_id') as $quizId) {
            dispatch(new RunSendMarks($quizId));
        }
    }
}
