<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Modules\Communication\Enums\Audience;
use Modules\Communication\Models\Announcement;
use Modules\Communication\ReadModels\ReaderPlaces;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Enums\CourseRole;
use Modules\Users\Contracts\StaffAccess;
use Modules\Users\Enums\Ability;

/**
 * Who may read and who may change an announcement.
 */
final readonly class AnnouncementAccess
{
    public function __construct(
        private CourseAccess $courses,
        private CourseGroups $groups,
        private ReaderPlaces $places,
        private StaffAccess $staff,
    ) {}

    /**
     * Null when the person must not learn that it exists.
     */
    public function open(int $id, int $userId): ?OpenAnnouncement
    {
        $announcement = Announcement::query()->notDeleted()->withReadBy($userId)->find($id);

        if (! $announcement instanceof Announcement) {
            return null;
        }

        return $announcement->course_id === null
            ? $this->outsideCourses($announcement, $userId)
            : $this->inCourse($announcement, $announcement->course_id, $userId);
    }

    /**
     * Authors change their own announcements, and teachers every one of their course.
     */
    public function canEditInCourse(CourseAccessData $course, int $authorId, int $userId): bool
    {
        return $course->can(Ability::PostAnnouncements) && ($authorId === $userId || $course->can(Ability::EditCourseSettings));
    }

    private function inCourse(Announcement $announcement, int $courseId, int $userId): ?OpenAnnouncement
    {
        $course = $this->courses->course($courseId, $userId);

        if (! $course instanceof CourseAccessData) {
            return null;
        }

        $canEdit = $this->canEditInCourse($course, $announcement->author_id, $userId);
        $canRead = $announcement->isPublished() && ($course->role !== CourseRole::Student || match ($announcement->audience) {
            Audience::Everyone, Audience::Students => true,
            Audience::Staff => false,
            Audience::Group => in_array($announcement->group_id, $this->groups->idsByUser($courseId, [$userId])[$userId] ?? [], true),
        });

        return $canEdit || $canRead ? new OpenAnnouncement($announcement, $course, $canEdit) : null;
    }

    private function outsideCourses(Announcement $announcement, int $userId): ?OpenAnnouncement
    {
        $canEdit = $this->staff->reach($userId, Ability::BroadcastAnnouncements)->includes($announcement->org_unit_id);

        if ($canEdit) {
            return new OpenAnnouncement($announcement, null, true);
        }

        return Announcement::query()->whereKey($announcement->id)->published()->addressedTo($this->places->of($userId))->exists()
            ? new OpenAnnouncement($announcement, null, false)
            : null;
    }
}
