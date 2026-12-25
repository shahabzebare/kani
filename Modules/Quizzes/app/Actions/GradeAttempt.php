<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\AttemptQuestion;
use Modules\Quizzes\Services\AttemptTotals;
use Modules\Quizzes\Services\AutoMarks;
use Modules\Quizzes\Services\MarkingGate;

/**
 * Marks an attempt that was handed in. Does nothing the second time.
 */
final readonly class GradeAttempt
{
    public function __construct(
        private MarkingGate $gate,
        private AutoMarks $marks,
        private AttemptTotals $totals,
    ) {}

    /**
     * @return bool false when the marks of the quiz are being corrected, so that this has to wait a moment
     */
    public function handle(int $attemptId): bool
    {
        return DB::transaction(function () use ($attemptId): bool {
            $attempt = Attempt::query()->where('state', AttemptState::Submitted)->lockForUpdate()->find($attemptId);

            if ($attempt === null) {
                return true;
            }

            if (! $this->gate->enter($attempt->quiz_id)) {
                return false;
            }

            $this->marks->write($attempt, AttemptQuestion::query()->ofAttempt($attempt->id)->inOrder());
            $this->totals->refresh($attempt);

            return true;
        });
    }
}
