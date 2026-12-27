<?php

declare(strict_types=1);

namespace Modules\Communication\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Modules\Communication\Enums\AnnouncementScope;
use Modules\Communication\Enums\AnnouncementStatus;
use Modules\Communication\Enums\Audience;
use Modules\Communication\Models\Announcement;
use Modules\Communication\ReadModels\Readership;
use Modules\Users\Data\Reach;

/**
 * @extends Builder<Announcement>
 */
final class AnnouncementQuery extends Builder
{
    public function notDeleted(): self
    {
        return $this->whereNull('deleted_at');
    }

    public function published(): self
    {
        return $this->notDeleted()->where('status', AnnouncementStatus::Published);
    }

    public function notPublished(): self
    {
        return $this->notDeleted()->where('status', '<>', AnnouncementStatus::Published);
    }

    public function inCourse(int $courseId): self
    {
        return $this->where('course_id', $courseId);
    }

    /**
     * Announcements for a unit or for the whole university, which are written outside courses.
     */
    public function outsideCourses(): self
    {
        return $this->where('scope', '<>', AnnouncementScope::Course);
    }

    /**
     * Those that may be written and changed by someone with this reach.
     */
    public function within(Reach $reach): self
    {
        return $reach->everywhere
            ? $this->outsideCourses()
            : $this->whereIntegerInRaw('org_unit_id', $reach->orgUnitIds);
    }

    public function forAudience(Audience ...$audiences): self
    {
        return $this->whereIn('audience', $audiences);
    }

    /**
     * What a student may read in their courses.
     *
     * @param  QueryBuilder  $ownGroups  see OwnGroups
     */
    public function forStudent(QueryBuilder $ownGroups): self
    {
        return $this->where(fn (self $any): self => $any
            ->forAudience(Audience::Everyone, Audience::Students)
            ->orWhere(fn (self $query): self => $query->forAudience(Audience::Group)->whereIn('group_id', $ownGroups)));
    }

    /**
     * Those that are meant for a person, from all their courses and units.
     */
    public function addressedTo(Readership $reader): self
    {
        return $this->where(fn (self $any): self => $any
            // Staff of a course see everything in it, also what is only for students.
            ->whereIntegerInRaw('course_id', $reader->staffCourseIds)
            ->orWhere(fn (self $query): self => $query
                ->whereIntegerInRaw('course_id', $reader->studentCourseIds)
                ->forStudent($reader->ownGroups))
            ->orWhere(fn (self $query): self => $query
                ->whereIntegerInRaw('org_unit_id', $reader->studentUnitIds)
                ->forAudience(Audience::Everyone, Audience::Students))
            ->orWhere(fn (self $query): self => $query
                ->whereIntegerInRaw('org_unit_id', $reader->staffUnitIds)
                ->forAudience(Audience::Everyone, Audience::Staff))
            ->orWhere(fn (self $query): self => $query
                ->where('scope', AnnouncementScope::Site)
                ->forAudience(...$reader->siteAudiences())));
    }

    /**
     * Adds is_read, which is also true for the author.
     */
    public function withReadBy(int $userId): self
    {
        return $this->select('announcements.*')->selectRaw(
            '(author_id = ? or exists (select from announcement_reads r where r.announcement_id = announcements.id and r.user_id = ?)) as is_read',
            [$userId, $userId],
        );
    }

    /**
     * Pinned ones first, then the newest.
     */
    public function inReadingOrder(): self
    {
        return $this->orderByRaw('coalesce(pinned_until > now(), false) desc')->latest('published_at')->latest('id');
    }
}
