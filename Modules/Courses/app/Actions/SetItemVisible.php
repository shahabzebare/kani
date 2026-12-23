<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Models\ContentItem;
use Modules\Courses\Services\CourseStructure;

final readonly class SetItemVisible
{
    public function __construct(private CourseStructure $structure) {}

    public function handle(ContentItem $item, bool $visible): void
    {
        $this->structure->change($item->course_id, fn (): bool => $item->update(['is_visible' => $visible]));
    }
}
