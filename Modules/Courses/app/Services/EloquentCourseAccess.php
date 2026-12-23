<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\ItemAccessData;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\CourseSection;
use Modules\Users\Enums\Ability;

final readonly class EloquentCourseAccess implements CourseAccess
{
    public function __construct(
        private CourseVisits $visits,
        private DescribeItem $describeItem,
    ) {}

    public function course(int $courseId, int $userId): ?CourseAccessData
    {
        return $this->visits->find($courseId, $userId)?->access;
    }

    public function item(int $itemId, int $userId): ?ItemAccessData
    {
        $item = ContentItem::query()->notDeleted()->with('section')->find($itemId);

        if (! $item instanceof ContentItem) {
            return null;
        }

        $course = $this->course($item->course_id, $userId);

        if (! $course instanceof CourseAccessData) {
            return null;
        }

        return ($item->is_visible && $item->section->is_visible) || $course->can(Ability::ViewHiddenCourses)
            ? new ItemAccessData($this->describeItem->describe($item), $course)
            : null;
    }

    public function section(int $sectionId, int $userId): ?CourseAccessData
    {
        $section = CourseSection::query()->notDeleted()->find($sectionId);

        return $section instanceof CourseSection ? $this->course($section->course_id, $userId) : null;
    }
}
