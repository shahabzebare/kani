<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Users\Contracts\KeepsAccounts;

/**
 * Submissions and grades belong to the university, so their student's account stays.
 */
final readonly class AssignmentRecords implements KeepsAccounts
{
    public function hasRecordsOf(int $userId): bool
    {
        return AssignmentSubmission::query()->where('student_id', $userId)->exists();
    }
}
