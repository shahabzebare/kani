<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Courses\Models\CourseMember;
use Modules\Users\Contracts\KeepsAccounts;

final readonly class CourseRecords implements KeepsAccounts
{
    public function hasRecordsOf(int $userId): bool
    {
        return CourseMember::query()->where('user_id', $userId)->exists();
    }
}
