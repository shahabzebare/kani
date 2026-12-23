<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Models\GradeEvent;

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
}
