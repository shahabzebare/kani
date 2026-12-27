<?php

declare(strict_types=1);

namespace Modules\Courses\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Core\Contracts\SearchText;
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
        return $this
            ->notDeleted()
            ->withMembershipOf($userId)
            ->whereNotNull('member.id')
            ->where(fn (self $query): self => $query->where('courses.is_visible', true)->orWhereIn('member.role', $this->rolesSeeingHidden()))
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
     * The courses that CourseVisits lets this person open, for a list that must not show more. Call withMembershipOf()
     * before.
     *
     * @param  Reach  $viewing  where they have Ability::ViewCourses
     * @param  Reach  $seeingHidden  where they have Ability::ViewHiddenCourses
     * @param  list<int>  $hiddenUnits  a course in a hidden unit is hidden too
     */
    public function openTo(Reach $viewing, Reach $seeingHidden, array $hiddenUnits): self
    {
        $this->notDeleted();

        if (! $viewing->everywhere) {
            $this->where(fn (self $query): self => $query
                ->whereNotNull('member.id')
                ->orWhereIn('courses.org_unit_id', $viewing->orgUnitIds));
        }

        if (! $seeingHidden->everywhere) {
            $this->where(fn (self $query): self => $query
                ->where(fn (self $shown): self => $shown->where('courses.is_visible', true)->whereNotIn('courses.org_unit_id', $hiddenUnits))
                ->orWhereIn('member.role', $this->rolesSeeingHidden())
                ->orWhereIn('courses.org_unit_id', $seeingHidden->orgUnitIds));
        }

        return $this;
    }

    /**
     * Matches every word anywhere in the code or the titles, using the trigram index. Empty text finds everything.
     */
    public function matching(string $text): self
    {
        foreach (resolve(SearchText::class)->words($text) as $word) {
            $this->where('courses.search_text', 'like', '%'.addcslashes($word, '%_\\').'%');
        }

        return $this;
    }

    /**
     * The best matches first, for a short list while something is typed. The search text starts with the code, so
     * a code comes before a title. Archived courses are last, and the person's own ones first among equals.
     */
    public function bestFirst(string $text): self
    {
        $first = addcslashes(resolve(SearchText::class)->words($text)[0] ?? '', '%_\\');

        return $this
            ->orderByRaw('courses.archived_at is not null')
            ->orderByRaw('case when courses.search_text like ? then 0 when courses.search_text like ? then 1 else 2 end', ["{$first}%", "% {$first}%"])
            ->orderByRaw('member.id is null, courses.id desc');
    }

    /**
     * @return list<CourseRole>
     */
    private function rolesSeeingHidden(): array
    {
        return array_values(array_filter(CourseRole::cases(), fn (CourseRole $role): bool => $role->allows(Ability::ViewHiddenCourses)));
    }
}
