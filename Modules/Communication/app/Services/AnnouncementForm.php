<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Modules\Communication\Data\AnnouncementFormData;
use Modules\Communication\Enums\AnnouncementStatus;
use Modules\Communication\Enums\PublishMode;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\CourseAccessData;
use Modules\Files\Data\FileData;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Data\OrgUnitSummaryData;
use Modules\Users\Data\Reach;
use Modules\Users\Enums\Ability;

/**
 * What the form of an announcement starts with.
 */
final readonly class AnnouncementForm
{
    public function __construct(
        private AttachedFiles $attached,
        private AnnouncementFiles $files,
        private CampusClock $clock,
        private CourseGroups $groups,
        private CourseHeader $header,
        private CurrentUser $user,
        private OrgUnitDirectory $orgUnits,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function forNew(?CourseAccessData $course): array
    {
        return [
            ...$this->choices($course),
            'action' => $course instanceof CourseAccessData ? route('courses.announcements.store', $course->courseId, false) : route('announcements.store', [], false),
            'backUrl' => $course instanceof CourseAccessData ? route('courses.announcements.index', $course->courseId, false) : route('announcements.index', [], false),
            'status' => null,
            'values' => new AnnouncementFormData('', ''),
            'files' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function forExisting(OpenAnnouncement $open): array
    {
        $announcement = $open->announcement;
        $files = $this->files->of($announcement->id);
        $url = route('announcements.show', $announcement->id, false);

        return [
            ...$this->choices($open->course),
            'action' => $url,
            'backUrl' => $url,
            'status' => $announcement->status,
            'values' => new AnnouncementFormData(
                title: $announcement->title,
                body: $announcement->body_html,
                fileIds: array_map(fn (FileData $file): string => $file->id, $files),
                audience: $announcement->audience,
                groupId: $announcement->group_id,
                orgUnitId: $open->course instanceof CourseAccessData ? null : $announcement->org_unit_id ?? $this->universityId(),
                isUrgent: $announcement->is_urgent,
                publish: $announcement->status === AnnouncementStatus::Scheduled ? PublishMode::Later : PublishMode::Now,
                publishAt: $this->clock->write($announcement->publish_at),
                pinnedUntil: $this->clock->day($announcement->pinned_until),
            ),
            'files' => $files,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function choices(?CourseAccessData $course): array
    {
        return [
            'course' => $course instanceof CourseAccessData ? $this->header->of($course) : null,
            'groups' => $course instanceof CourseAccessData ? $this->groups->of($course->courseId) : [],
            // The university itself comes first for people who may announce to everyone.
            'units' => $course instanceof CourseAccessData ? [] : array_map(
                fn (OrgUnitSummaryData $unit): array => ['id' => $unit->id, 'name' => $unit->name, 'depth' => $unit->depth],
                $this->orgUnits->options($this->user->reach(Ability::BroadcastAnnouncements)),
            ),
            'allowsUrgent' => ! $course instanceof CourseAccessData || $course->can(Ability::EditCourseSettings),
            'maxFileBytes' => $this->attached->maxBytes(),
            'timeZone' => config()->string('kani.time_zone'),
        ];
    }

    /**
     * The form shows the whole university as the unit at the top.
     */
    private function universityId(): ?int
    {
        return array_find($this->orgUnits->options(new Reach(everywhere: true)), fn (OrgUnitSummaryData $unit): bool => $unit->depth === 0)?->id;
    }
}
