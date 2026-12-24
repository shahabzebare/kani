<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Grades\Models\GradeEntry;
use Modules\Users\Contracts\KeepsAccounts;

/**
 * A person with marks keeps their account, so that the marks keep their person.
 */
final readonly class GradeRecords implements KeepsAccounts
{
    public function hasRecordsOf(int $userId): bool
    {
        return GradeEntry::query()->ofStudents([$userId])->exists();
    }
}
