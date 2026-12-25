<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Exam\ExamStore;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Queries\AttemptQuery;
use Modules\Quizzes\ReadModels\ExtendedTimes;

/**
 * Gives running attempts their times again, after a teacher changed a quiz or an extension. Each student gets their
 * own. Only the deadline changes: answers, and the page that may save them, stay as they are. Pages learn the new
 * deadline with the next save.
 */
final readonly class RescheduleAttempts
{
    public function __construct(
        private ExamStore $store,
        private ExtendedTimes $times,
    ) {}

    /**
     * @param  list<int>|null  $userIds  null for everyone
     */
    public function handle(Quiz $quiz, ?array $userIds = null): void
    {
        DB::transaction(function () use ($quiz, $userIds): void {
            $running = fn (): AttemptQuery => Attempt::query()->where('quiz_id', $quiz->id)->open()
                ->when($userIds !== null, fn (AttemptQuery $query): AttemptQuery => $query->whereIntegerInRaw('user_id', $userIds ?? []));
            // A preview has the time limit of the class and never closes.
            $own = DB::table('quizzes as q')
                ->crossJoin('quiz_attempts as t')
                ->leftJoinSub($this->times->ofQuiz($quiz->id), 'x', fn (JoinClause $join): JoinClause => $join->on('x.student_id', 't.user_id')->whereRaw('not t.is_preview'))
                // Without a binding, because updateFrom() puts those of a joined query in the wrong place.
                ->whereIntegerInRaw('q.id', [$quiz->id])
                ->whereColumn('t.quiz_id', 'q.id')
                ->selectRaw('t.id as attempt_id, least(t.started_at + make_interval(secs => '.ExtendedTimes::TIME_LIMIT.'), case when t.is_preview then null else '.ExtendedTimes::CLOSES_AT.' end) as deadline_at');

            $running()->toBase()
                ->joinSub($own, 'own', 'own.attempt_id', '=', 'quiz_attempts.id')
                ->updateFrom(['deadline_at' => DB::raw('own.deadline_at'), 'updated_at' => now()]);

            $attempts = $running()->get(['id', 'deadline_at']);

            DB::afterCommit(function () use ($quiz, $attempts): void {
                foreach ($attempts as $attempt) {
                    $this->store->reschedule($attempt, $quiz->network_allowance_seconds, $quiz->allowed_networks);
                }
            });
        });
    }
}
