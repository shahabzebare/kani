<?php

declare(strict_types=1);

namespace Modules\Notifications\ReadModels;

use Illuminate\Support\Facades\DB;

/**
 * Whether a reminder about an assignment has become pointless.
 */
final readonly class HandedInWork
{
    public function isIn(int $assignmentId, int $studentId): bool
    {
        return DB::table('assignment_submissions')
            ->where('assignment_id', $assignmentId)
            ->where('student_id', $studentId)
            ->where('is_latest', true)
            ->where('status', 'submitted')
            ->exists();
    }
}
