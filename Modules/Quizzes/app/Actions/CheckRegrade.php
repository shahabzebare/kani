<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Data\QuestionChangeData;
use Modules\Quizzes\Enums\RegradeStatus;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Models\Regrade;
use Modules\Quizzes\Services\PlanRegrade;
use Modules\Quizzes\Services\RegradeResults;

/**
 * Works out whose points a regrade would change, for a teacher to look at. No mark changes here.
 */
final readonly class CheckRegrade
{
    public function __construct(
        private PlanRegrade $plan,
        private RegradeResults $results,
    ) {}

    public function handle(int $regradeId): void
    {
        DB::transaction(function () use ($regradeId): void {
            $regrade = Regrade::query()->inStatus(RegradeStatus::Checking)->lockForUpdate()->find($regradeId);

            if ($regrade === null) {
                return;
            }

            $quiz = Quiz::query()->findOrFail($regrade->quiz_id);
            $basis = $this->plan->basis($quiz);
            $plan = $this->plan->of($quiz, array_map(QuestionChangeData::from(...), $regrade->changes));

            $this->results->replace($regrade, $plan);
            $regrade->update([
                'status' => RegradeStatus::Ready,
                'summary' => $plan->summary->toArray(),
                'basis' => $basis,
                'checks' => $regrade->checks + 1,
                'checked_at' => now(),
            ]);
        });
    }
}
