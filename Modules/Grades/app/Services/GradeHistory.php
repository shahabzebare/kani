<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Models\GradeEvent;
use Modules\Grades\Models\GradeItem;

/**
 * Writes the grade history. Call it in the transaction of the change it describes.
 */
final readonly class GradeHistory
{
    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function write(Author $author, GradeEventType $type, int $courseId, ?int $itemId = null, ?int $userId = null, ?array $old = null, ?array $new = null, ?string $reason = null): void
    {
        GradeEvent::query()->create([
            'course_id' => $courseId,
            'grade_item_id' => $itemId,
            'user_id' => $userId,
            'actor_id' => $author->userId,
            'actor_role' => $author->role,
            'request_id' => $author->requestId,
            'source' => $author->source,
            'event_type' => $type,
            'old_value' => $old,
            'new_value' => $new,
            'reason' => $reason,
        ]);
    }

    /**
     * One line per student for a change of many marks in one column.
     *
     * @param  list<array{userId: int, type: GradeEventType, old: array<string, mixed>|null, new: array<string, mixed>|null}>  $changes
     */
    public function writeMarks(Author $author, GradeItem $item, array $changes, ?string $reason = null): void
    {
        GradeEvent::query()->insert(array_map(fn (array $change): array => [
            'course_id' => $item->course_id,
            'grade_item_id' => $item->id,
            'user_id' => $change['userId'],
            'actor_id' => $author->userId,
            'actor_role' => $author->role,
            'request_id' => $author->requestId,
            'source' => $author->source,
            'event_type' => $change['type']->value,
            'old_value' => $change['old'] === null ? null : json_encode($change['old'], JSON_THROW_ON_ERROR),
            'new_value' => $change['new'] === null ? null : json_encode($change['new'], JSON_THROW_ON_ERROR),
            'reason' => $reason,
        ], $changes));
    }
}
