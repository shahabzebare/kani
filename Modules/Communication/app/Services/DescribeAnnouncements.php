<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Illuminate\Support\Collection;
use Modules\Communication\Data\AnnouncementData;
use Modules\Communication\Enums\AnnouncementScope;
use Modules\Communication\Models\Announcement;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Contracts\UserDirectory;

/**
 * Describes a page of announcements with one query for their authors.
 */
final readonly class DescribeAnnouncements
{
    public function __construct(
        private CourseGroups $groups,
        private UserDirectory $users,
        private OrgUnitDirectory $orgUnits,
        private WrittenText $text,
    ) {}

    /**
     * @param  Collection<int, Announcement>  $announcements  read with withReadBy()
     * @param  array<int, string>  $courseCodes  keyed by course id, to name the course of each. Leave out inside a course
     * @return list<AnnouncementData>
     */
    public function of(Collection $announcements, array $courseCodes = []): array
    {
        $rows = array_values($announcements->all());
        $authors = $this->users->findMany(array_values(array_unique(array_map(fn (Announcement $row): int => $row->author_id, $rows))));
        $groups = $this->groups->names(array_values(array_filter(array_map(fn (Announcement $row): ?int => $row->group_id, $rows))));

        return array_map(fn (Announcement $row): AnnouncementData => new AnnouncementData(
            id: $row->id,
            title: $row->title,
            excerpt: $this->text->excerpt($row->body_text),
            place: $this->place($row, $courseCodes),
            author: $authors[$row->author_id] ?? null,
            audience: $row->audience,
            group: $groups[$row->group_id ?? 0] ?? null,
            status: $row->status,
            isUrgent: $row->is_urgent,
            isPinned: $row->isPinned(),
            isRead: $row->is_read === true,
            publishedAt: $row->published_at ?? $row->publish_at,
            editedAt: $row->edited_at,
            url: route('announcements.show', $row->id, false),
        ), $rows);
    }

    /**
     * @param  array<int, string>  $courseCodes
     */
    private function place(Announcement $row, array $courseCodes): ?string
    {
        $courseId = $row->course_id ?? 0;
        $unitId = $row->org_unit_id ?? 0;

        return match ($row->scope) {
            AnnouncementScope::Course => $courseCodes[$courseId] ?? null,
            AnnouncementScope::OrgUnit => ($this->orgUnits->findMany([$unitId])[$unitId] ?? null)?->name,
            AnnouncementScope::Site => $this->wholeUniversity(),
        };
    }

    private function wholeUniversity(): string
    {
        return __('announcements.whole_university');
    }
}
