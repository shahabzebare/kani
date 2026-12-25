<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Modules\Communication\Data\AnnouncementData;
use Modules\Communication\Models\Announcement;
use Modules\Communication\Queries\AnnouncementQuery;
use Modules\Communication\ReadModels\OwnGroups;
use Modules\Courses\Contracts\ProvidesCourseNotices;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\CourseNoticeData;
use Modules\Courses\Enums\CourseRole;
use Modules\Users\Enums\Ability;

/**
 * The announcements of one course: a page of its own, and what is new or pinned at the top of the course page.
 */
final readonly class CourseAnnouncements implements ProvidesCourseNotices
{
    public const int PER_PAGE = 20;

    private const int NOTICES = 3;

    public function __construct(
        private DescribeAnnouncements $describe,
        private OwnGroups $ownGroups,
        private WrittenText $text,
    ) {}

    /**
     * @return array{rows: list<AnnouncementData>, total: int}
     */
    public function page(CourseAccessData $course, int $userId, int $page): array
    {
        $query = $this->published($course, $userId);

        return [
            'total' => $query->count(),
            'rows' => $this->describe->of($query->withReadBy($userId)->inReadingOrder()->forPage($page, self::PER_PAGE)->get()),
        ];
    }

    /**
     * Drafts and planned announcements that this person may change.
     *
     * @return list<AnnouncementData>
     */
    public function notPublished(CourseAccessData $course, int $userId): array
    {
        if (! $course->can(Ability::PostAnnouncements)) {
            return [];
        }

        return $this->describe->of(Announcement::query()->withReadBy($userId)->notPublished()->inCourse($course->courseId)
            ->unless($course->can(Ability::EditCourseSettings), fn (AnnouncementQuery $query): AnnouncementQuery => $query->where('author_id', $userId))
            ->latest('id')
            ->limit(self::PER_PAGE)
            ->get());
    }

    public function notices(CourseAccessData $course, int $userId): array
    {
        $rows = Announcement::query()
            ->fromSub($this->published($course, $userId)->withReadBy($userId), 'announcements')
            // Someone who joins late isn't met by everything that was said before.
            ->where(fn (AnnouncementQuery $query): AnnouncementQuery => $query
                ->where('pinned_until', '>', now())
                ->orWhere(fn (AnnouncementQuery $query): AnnouncementQuery => $query
                    ->where('is_read', false)
                    ->where('published_at', '>', now()->subDays(config()->integer('communication.new_for_days')))))
            ->inReadingOrder()
            ->limit(self::NOTICES)
            ->get();

        return array_values(array_map(fn (Announcement $row): CourseNoticeData => new CourseNoticeData(
            title: $row->title,
            text: $this->text->excerpt($row->body_text),
            url: route('announcements.show', $row->id, false),
            at: $row->published_at,
            isNew: $row->is_read !== true,
            isUrgent: $row->is_urgent,
        ), $rows->all()));
    }

    private function published(CourseAccessData $course, int $userId): AnnouncementQuery
    {
        return Announcement::query()->published()->inCourse($course->courseId)
            ->when($course->role === CourseRole::Student, fn (AnnouncementQuery $query): AnnouncementQuery => $query->forStudent($this->ownGroups->of($userId)));
    }
}
