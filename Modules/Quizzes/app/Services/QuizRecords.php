<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Quizzes\Models\Attempt;
use Modules\Users\Contracts\KeepsAccounts;

/**
 * Attempts belong to the university, so their person's account stays. That includes a teacher's preview until it is
 * deleted.
 */
final readonly class QuizRecords implements KeepsAccounts
{
    public function hasRecordsOf(int $userId): bool
    {
        return Attempt::query()->where('user_id', $userId)->exists();
    }
}
