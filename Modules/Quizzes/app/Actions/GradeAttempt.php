<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\AttemptQuestion;
use Modules\Quizzes\Services\AttemptTotals;
use Modules\Quizzes\Services\AutoMarks;

/**
 * Marks an attempt that was handed in. Does nothing the second time.
 */
final readonly class GradeAttempt
{
    public function __construct(
        private AutoMarks $marks,
        private AttemptTotals $totals,
    ) {}

    public function handle(int $attemptId): void
    {
        DB::transaction(function () use ($attemptId): void {
            $attempt = Attempt::query()->where('state', AttemptState::Submitted)->lockForUpdate()->find($attemptId);

            if ($attempt === null) {
                return;
            }

            $this->marks->write($attempt->id, AttemptQuestion::query()->ofAttempt($attempt->id)->inOrder());
            $this->totals->refresh($attempt);
        });
    }
}
