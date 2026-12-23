<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\CourseSection;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

/**
 * Finds sections and items for someone who is about to change them. Answers 404 or 403 when they may not.
 */
final readonly class EditableContent
{
    public function __construct(
        private CurrentUser $user,
        private CourseVisits $visits,
    ) {}

    public function section(int $id, bool $deleted = false): CourseSection
    {
        $section = CourseSection::query()->whereNull('deleted_at', not: $deleted)->findOrFail($id);
        $this->visits->openFor(Ability::EditCourseContent, $section->course_id, $this->user->id());

        return $section;
    }

    /**
     * An item in the bin that was deleted with its section can't be found: the section is restored as a whole.
     */
    public function item(int $id, bool $deleted = false): ContentItem
    {
        $item = ContentItem::query()->whereNull('deleted_at', not: $deleted)->whereNull('delete_batch_id')->findOrFail($id);
        $this->visits->openFor(Ability::EditCourseContent, $item->course_id, $this->user->id());

        return $item;
    }
}
