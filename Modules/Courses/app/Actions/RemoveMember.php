<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Courses\Enums\MemberSource;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Models\CourseMember;
use Modules\Courses\Models\CourseMemberSource;
use Modules\Courses\Services\CoursePeople;

/**
 * Takes a person out of a course. Their work stays, and comes back when they are added again.
 */
final readonly class RemoveMember
{
    public function __construct(private CoursePeople $people) {}

    public function handle(CourseMember $member, int $removedBy): void
    {
        $fromStudentSystem = CourseMemberSource::query()->ofMember($member->id)->where('source', MemberSource::Sis)->exists();

        if ($fromStudentSystem) {
            throw ValidationException::withMessages(['member' => __('courses.member_from_sis')]);
        }

        DB::transaction(function () use ($member, $removedBy): void {
            CourseMemberSource::query()->ofMember($member->id)->delete();
            $member->update([
                'status' => MemberStatus::Removed,
                'status_reason' => null,
                'status_changed_at' => now(),
                'status_changed_by' => $removedBy,
            ]);
            $this->people->forget($member->course_id);
        });
    }
}
