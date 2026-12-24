<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Exam\ExamStore;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Quiz;

/**
 * Gives running attempts the times of a quiz that a teacher changed. Their pages learn it with the next save.
 */
final readonly class RescheduleAttempts
{
    public function __construct(private ExamStore $store) {}

    public function handle(Quiz $quiz): void
    {
        DB::transaction(function () use ($quiz): void {
            DB::update(<<<'SQL'
                UPDATE quiz_attempts AS attempt
                SET deadline_at = least(
                        attempt.started_at + make_interval(secs => quiz.time_limit_seconds),
                        CASE WHEN attempt.is_preview THEN NULL ELSE quiz.closes_at END
                    ), updated_at = now()
                FROM quizzes AS quiz
                WHERE quiz.id = ? AND attempt.quiz_id = quiz.id AND attempt.state = 'in_progress'
            SQL, [$quiz->id]);

            $running = Attempt::query()->where('quiz_id', $quiz->id)->open()->get(['id', 'deadline_at']);

            DB::afterCommit(function () use ($quiz, $running): void {
                foreach ($running as $attempt) {
                    $this->store->reschedule($attempt, $quiz->network_allowance_seconds, $quiz->allowed_networks);
                }
            });
        });
    }
}
