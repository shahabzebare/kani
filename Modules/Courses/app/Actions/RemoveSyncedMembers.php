<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Core\Data\SyncChange;
use Modules\Core\Data\SyncLoss;
use Modules\Core\Data\SyncResult;
use Modules\Core\Enums\SyncAction;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Models\CourseMember;
use Modules\Courses\Models\CourseMemberSource;
use Modules\Courses\Services\CoursePeople;

/**
 * Suspends members whom the student system no longer lists. Their work and grades stay, and they come back with
 * everything when they are listed again.
 */
final readonly class RemoveSyncedMembers
{
    public function __construct(private CoursePeople $people) {}

    /**
     * @param  list<SyncLoss>  $losses
     */
    public function handle(array $losses): SyncResult
    {
        $losses = array_column($losses, null, 'subjectId');

        return DB::transaction(function () use ($losses): SyncResult {
            $changes = [];
            $courses = [];
            $members = CourseMember::query()->fromStudentSystem()->whereIntegerInRaw('id', array_keys($losses))->orderBy('id')->lockForUpdate()->get();
            $memberIds = $members->modelKeys();

            CourseMemberSource::query()->fromStudentSystem()->whereIn('course_member_id', $memberIds)->delete();

            $staying = CourseMemberSource::query()->whereIn('course_member_id', $memberIds)->pluck('course_member_id')->flip();

            foreach ($members as $member) {
                $losesAccess = $member->status === MemberStatus::Active && ! $staying->has($member->id);
                $externalId = $losses[$member->id]->externalId;
                $courses[$member->course_id] = true;

                if (! $losesAccess) {
                    $changes[] = new SyncChange(SyncAction::SourceRemoved, $member->id, $externalId);

                    continue;
                }

                $member->update([
                    'status' => MemberStatus::Suspended,
                    'status_reason' => CourseMember::REMOVED_BY_STUDENT_SYSTEM,
                    'status_changed_at' => now(),
                    'status_changed_by' => null,
                ]);
                $changes[] = new SyncChange(SyncAction::Suspended, $member->id, $externalId, ['status' => MemberStatus::Active->value], ['status' => MemberStatus::Suspended->value]);
            }

            foreach (array_keys($courses) as $courseId) {
                $this->people->forget($courseId);
            }

            return new SyncResult($changes);
        });
    }
}
