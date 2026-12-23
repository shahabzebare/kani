<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Models\ContentItem;
use Modules\Courses\Services\CourseStructure;

final readonly class DeleteItem
{
    public function __construct(private CourseStructure $structure) {}

    public function handle(ContentItem $item, int $userId): void
    {
        $this->structure->change($item->course_id, fn (): bool => $item->update(['deleted_at' => now(), 'deleted_by' => $userId, 'position' => null]));
    }
}
