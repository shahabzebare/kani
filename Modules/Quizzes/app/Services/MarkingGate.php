<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Illuminate\Support\Facades\DB;

/**
 * Keeps the marking of single attempts and the regrade of their whole quiz apart.
 *
 * Without it, an attempt could be marked by the old rules in the same moment as a regrade brings new ones, and be
 * missed. Marking never waits here, so a regrade can't hold up the workers of an exam.
 */
final readonly class MarkingGate
{
    /**
     * For one attempt. Lasts until the end of the transaction.
     *
     * @return bool false while a regrade is being applied: try again in a moment
     */
    public function enter(int $quizId): bool
    {
        return DB::scalar('SELECT pg_try_advisory_xact_lock_shared(hashtextextended(?, 0))', [$this->key($quizId)]) === true;
    }

    /**
     * For a regrade. Waits for attempts that are being marked right now.
     */
    public function close(int $quizId): void
    {
        DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', [$this->key($quizId)]);
    }

    private function key(int $quizId): string
    {
        return "quiz-marks:{$quizId}";
    }
}
