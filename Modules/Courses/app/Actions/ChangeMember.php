<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Courses\Data\MemberChangeData;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberSource;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Models\CourseMember;
use Modules\Courses\Services\CoursePeople;

final readonly class ChangeMember
{
    public function __construct(private CoursePeople $people) {}

    public function handle(CourseMember $member, MemberChangeData $change, int $changedBy): void
    {
        DB::transaction(function () use ($member, $change, $changedBy): void {
            if ($change->role instanceof CourseRole) {
                // From now on the student system no longer decides this person's role.
                $member->update(['role' => $change->role, 'role_managed_by' => MemberSource::Manual->value]);
            }

            if ($change->isSuspended !== null) {
                $member->update([
                    'status' => $change->isSuspended ? MemberStatus::Suspended : MemberStatus::Active,
                    'status_reason' => $change->isSuspended ? 'staff' : null,
                    'status_changed_at' => now(),
                    'status_changed_by' => $changedBy,
                ]);
            }

            $this->people->forget($member->course_id);
        });
    }
}
