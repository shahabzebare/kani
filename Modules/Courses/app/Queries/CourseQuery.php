<?php

declare(strict_types=1);

namespace Modules\Courses\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Courses\Enums\CourseListStatus;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Models\AcademicTerm;
use Modules\Courses\Models\Course;
use Modules\Users\Data\Reach;
use Modules\Users\Enums\Ability;

/**
 * @extends Builder<Course>
 */
final class CourseQuery extends Builder
{
    public function notDeleted(): self
    {
        return $this->whereNull('courses.deleted_at');
    }

    /**
     * The courses of one term that the student system may change.
     */
    public function fromStudentSystem(string $termCode): self
    {
        return $this->notDeleted()
            ->whereNotNull('sis_code')
            ->whereNull('archived_at')
            ->whereIn('term_id', AcademicTerm::query()->where('sis_code', $termCode)->select('id'));
    }

    /**
     * Adds member_id, member_role and member_last_accessed_at, which stay null unless the person takes part now.
     */
    public function withMembershipOf(int $userId): self
    {
        return $this
            ->leftJoin('course_members as member', function (JoinClause $join) use ($userId): void {
                $join->on('member.course_id', '=', 'courses.id')
                    ->where('member.user_id', $userId)
                    ->where('member.status', MemberStatus::Active->value)
                    ->whereRaw('coalesce(member.starts_at <= now(), true)')
                    ->whereRaw('coalesce(member.ends_at > now(), true)');
            })
            ->select([
                'courses.*',
                'member.id as member_id',
                'member.role as member_role',
                'member.last_accessed_at as member_last_accessed_at',
            ]);
    }

    /**
     * The courses a person takes part in, the ones they opened last first. Students don't get hidden courses.
     */
    public function ofMember(int $userId): self
    {
        $seeing = array_filter(CourseRole::cases(), fn (CourseRole $role): bool => $role->allows(Ability::ViewHiddenCourses));

        return $this
            ->notDeleted()
            ->withMembershipOf($userId)
            ->whereNotNull('member.id')
            ->where(fn (self $query): self => $query->where('courses.is_visible', true)->orWhereIn('member.role', $seeing))
            ->orderByRaw('courses.archived_at is not null, member.last_accessed_at desc nulls last, courses.id desc');
    }

    public function inReach(Reach $reach): self
    {
        return $reach->everywhere ? $this : $this->whereIn('courses.org_unit_id', $reach->orgUnitIds);
    }

    public function withStatus(CourseListStatus $status): self
    {
        return match ($status) {
            CourseListStatus::Current => $this->notDeleted()->whereNull('archived_at'),
            CourseListStatus::Hidden => $this->notDeleted()->whereNull('archived_at')->where('is_visible', false),
            CourseListStatus::Archived => $this->notDeleted()->whereNotNull('archived_at'),
            CourseListStatus::Deleted => $this->whereNotNull('deleted_at'),
        };
    }

    /**
     * Searches the code and both titles. Empty text finds everything.
     */
    public function matching(string $text): self
    {
        if ($text === '') {
            return $this;
        }

        $pattern = '%'.addcslashes($text, '%_\\').'%';

        return $this->where(fn (self $query): self => $query
            ->where('courses.code', 'ilike', $pattern)
            ->orWhere('courses.title', 'ilike', $pattern)
            ->orWhere('courses.alt_title', 'ilike', $pattern));
    }
}
