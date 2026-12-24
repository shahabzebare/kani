<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Core\Data\SyncChange;
use Modules\Core\Data\SyncLoss;
use Modules\Core\Data\SyncProblem;
use Modules\Core\Data\SyncResult;
use Modules\Core\Enums\SyncAction;
use Modules\Core\Enums\SyncProblemCode;
use Modules\Courses\Data\SyncedMember;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberSource;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Events\CourseMembersAdded;
use Modules\Courses\Models\CourseMember;
use Modules\Courses\Models\CourseMemberSource;
use Modules\Courses\Services\CoursePeople;

/**
 * Brings one course in line with its members in the student system. See SyncsCourses::saveMembers().
 */
final readonly class SaveSyncedMembers
{
    public function __construct(private CoursePeople $people) {}

    /**
     * @param  list<SyncedMember>  $members
     */
    public function handle(int $courseId, array $members): SyncResult
    {
        return DB::transaction(function () use ($courseId, $members): SyncResult {
            $changes = [];
            $problems = [];
            $losses = [];
            $new = [];
            $listed = [];

            foreach ($members as $member) {
                $listed[$member->userId][] = $member;
            }

            $present = CourseMember::query()->inCourse($courseId)->orderBy('id')->lockForUpdate()->get()->keyBy('user_id');
            $refs = $this->refs($courseId);

            foreach ($listed as $userId => $enrolments) {
                $role = $this->strongest($enrolments);
                $existing = $present->get($userId);

                if (! $role instanceof CourseRole) {
                    $problems[] = new SyncProblem(SyncProblemCode::RoleUnknown, $enrolments[0]->enrolmentId, $existing?->id, $courseId, [
                        'role' => $enrolments[0]->roleName,
                        'user' => (string) $userId,
                    ]);
                }

                if ($existing instanceof CourseMember) {
                    $change = $this->update($existing, $role, $enrolments, $refs[$existing->id] ?? []);

                    if ($change instanceof SyncChange) {
                        $changes[] = $change;
                    }

                    if ($change?->action === SyncAction::Reactivated) {
                        $new[$existing->role->value][] = $userId;
                    }

                    if ($existing->status === MemberStatus::Suspended) {
                        $problems[] = new SyncProblem(SyncProblemCode::SuspensionKept, $enrolments[0]->enrolmentId, $existing->id, $courseId, ['user' => (string) $userId]);
                    }
                } elseif ($role instanceof CourseRole) {
                    $new[$role->value][] = $userId;
                    $changes[] = $this->create($courseId, $userId, $role, $enrolments);
                }
            }

            foreach ($present as $userId => $member) {
                if (isset($refs[$member->id]) && ! isset($listed[$userId])) {
                    $losses[] = new SyncLoss($member->id, $refs[$member->id][0], MemberStatus::Suspended->value, $courseId);
                }
            }

            if ($changes !== []) {
                $this->people->forget($courseId);
            }

            foreach ($new as $role => $userIds) {
                event(new CourseMembersAdded($courseId, $userIds, CourseRole::from($role)));
            }

            return new SyncResult($changes, $problems, $losses);
        });
    }

    /**
     * The enrolment ids that each member of the course has from the student system.
     *
     * @return array<int, non-empty-list<string>> keyed by member id
     */
    private function refs(int $courseId): array
    {
        $refs = [];
        $sources = CourseMemberSource::query()
            ->fromStudentSystem()
            ->whereIn('course_member_id', CourseMember::query()->inCourse($courseId)->select('id'))
            ->orderBy('source_ref')
            ->get();

        foreach ($sources as $source) {
            $refs[$source->course_member_id][] = $source->source_ref;
        }

        return $refs;
    }

    /**
     * Somebody who both coordinates and assists gets the role that allows more.
     *
     * @param  non-empty-list<SyncedMember>  $enrolments
     */
    private function strongest(array $enrolments): ?CourseRole
    {
        foreach (CourseRole::cases() as $role) {
            if (array_any($enrolments, fn (SyncedMember $enrolment): bool => $enrolment->role === $role)) {
                return $role;
            }
        }

        return null;
    }

    /**
     * @param  non-empty-list<SyncedMember>  $enrolments
     */
    private function create(int $courseId, int $userId, CourseRole $role, array $enrolments): SyncChange
    {
        $member = CourseMember::query()->create([
            'course_id' => $courseId,
            'user_id' => $userId,
            'role' => $role,
            'role_managed_by' => MemberSource::Sis->value,
            'status' => MemberStatus::Active,
            'status_changed_at' => now(),
        ]);
        $this->replaceRefs($member->id, [], $this->refsOf($enrolments));

        return new SyncChange(SyncAction::Created, $member->id, $enrolments[0]->enrolmentId, null, ['role' => $role->value]);
    }

    /**
     * @param  non-empty-list<SyncedMember>  $enrolments
     * @param  list<string>  $oldRefs
     */
    private function update(CourseMember $member, ?CourseRole $role, array $enrolments, array $oldRefs): ?SyncChange
    {
        $action = null;
        $before = [];
        $after = [];
        $newRefs = $this->refsOf($enrolments);
        $wasRemoved = $member->status === MemberStatus::Removed;

        if ($oldRefs !== $newRefs) {
            $this->replaceRefs($member->id, $oldRefs, $newRefs);
            $action = $oldRefs === [] ? SyncAction::SourceAdded : SyncAction::Updated;
            $before['enrolment'] = implode(', ', $oldRefs);
            $after['enrolment'] = implode(', ', $newRefs);
        }

        // Once staff have chosen a role by hand it is theirs, until the person has left and comes back.
        if ($role instanceof CourseRole && $role !== $member->role && ($wasRemoved || $member->role_managed_by === MemberSource::Sis)) {
            $action = SyncAction::Updated;
            $before['role'] = $member->role->value;
            $after['role'] = $role->value;
            $member->fill(['role' => $role, 'role_managed_by' => MemberSource::Sis->value]);
        }

        if ($wasRemoved || $member->status_reason === CourseMember::REMOVED_BY_STUDENT_SYSTEM) {
            $action = SyncAction::Reactivated;
            $before['status'] = $member->status->value;
            $after['status'] = MemberStatus::Active->value;
            $member->fill(['status' => MemberStatus::Active, 'status_reason' => null, 'status_changed_at' => now(), 'status_changed_by' => null]);
        }

        $member->save();

        return $action === null ? null : new SyncChange($action, $member->id, $enrolments[0]->enrolmentId, $before, $after);
    }

    /**
     * @param  non-empty-list<SyncedMember>  $enrolments
     * @return list<string>
     */
    private function refsOf(array $enrolments): array
    {
        $refs = array_values(array_unique(array_map(fn (SyncedMember $enrolment): string => $enrolment->enrolmentId, $enrolments)));
        sort($refs, SORT_STRING);

        return $refs;
    }

    /**
     * @param  list<string>  $old
     * @param  list<string>  $new
     */
    private function replaceRefs(int $memberId, array $old, array $new): void
    {
        CourseMemberSource::query()->insertOrIgnore(array_map(
            fn (string $ref): array => ['course_member_id' => $memberId, 'source' => MemberSource::Sis->value, 'source_ref' => $ref],
            $new,
        ));

        $stale = array_values(array_diff($old, $new));

        if ($stale !== []) {
            CourseMemberSource::query()->ofMember($memberId)->fromStudentSystem()->whereIn('source_ref', $stale)->delete();
        }
    }
}
