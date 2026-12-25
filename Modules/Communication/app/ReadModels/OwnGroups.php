<?php

declare(strict_types=1);

namespace Modules\Communication\ReadModels;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Courses\Enums\MemberStatus;

/**
 * The groups a person is in, from all their courses, as a part of the query that finds their announcements. That way
 * it costs no query of its own on the home page and on every course page.
 */
final readonly class OwnGroups
{
    public function of(int $userId): Builder
    {
        return DB::table('course_group_members as own_group')
            ->join('course_members as own', 'own.id', '=', 'own_group.course_member_id')
            ->where('own.user_id', $userId)
            ->where('own.status', MemberStatus::Active->value)
            ->select('own_group.group_id');
    }
}
