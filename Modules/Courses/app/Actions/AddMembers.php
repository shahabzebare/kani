<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberSource;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Events\CourseMembersAdded;
use Modules\Courses\Models\CourseMember;
use Modules\Courses\Models\CourseMemberSource;
use Modules\Courses\Services\CoursePeople;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UserSummaryData;

final readonly class AddMembers
{
    public function __construct(
        private UserDirectory $users,
        private CoursePeople $people,
    ) {}

    /**
     * People who are in the course already keep their role. People who were removed come back with their old work.
     *
     * @param  list<int>  $userIds
     * @return int how many people are new in the course
     */
    public function handle(int $courseId, array $userIds, CourseRole $role, int $addedBy): int
    {
        $active = array_filter($this->users->findMany($userIds), fn (UserSummaryData $user): bool => $user->isActive);

        if ($active === []) {
            return 0;
        }

        return DB::transaction(function () use ($courseId, $active, $role, $addedBy): int {
            $present = CourseMember::query()->inCourse($courseId)->enrolled()->whereIn('user_id', array_keys($active))->userIds();
            $new = array_values(array_diff(array_keys($active), $present));

            CourseMember::query()->upsert(
                array_map(fn (int $userId): array => [
                    'course_id' => $courseId,
                    'user_id' => $userId,
                    'role' => $role->value,
                    'status' => MemberStatus::Active->value,
                    'status_changed_at' => now(),
                    'status_changed_by' => $addedBy,
                ], $new),
                ['course_id', 'user_id'],
                ['role', 'status', 'status_changed_at', 'status_changed_by'],
            );

            $members = CourseMember::query()->inCourse($courseId)->whereIn('user_id', array_keys($active))->get(['id']);

            CourseMemberSource::query()->insertOrIgnore(array_values(array_map(fn (CourseMember $member): array => [
                'course_member_id' => $member->id,
                'source' => MemberSource::Manual->value,
                'added_by' => $addedBy,
            ], $members->all())));

            if ($new !== []) {
                $this->people->forget($courseId);
                event(new CourseMembersAdded($courseId, $new, $role));
            }

            return count($new);
        });
    }
}
