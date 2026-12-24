<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Modules\Quizzes\Exam\ExamStore;
use Modules\Quizzes\Jobs\RunSubmitAttempt;

/**
 * Hands in attempts whose time is over, and finishes those that a crash left halfway.
 */
final readonly class SweepDeadlines
{
    private const int AT_ONCE = 500;

    public function __construct(private ExamStore $store) {}

    public function handle(): void
    {
        do {
            $due = $this->store->due(self::AT_ONCE);

            foreach ($due as $id) {
                dispatch(new RunSubmitAttempt($id));
            }
        } while (count($due) === self::AT_ONCE);
    }
}
