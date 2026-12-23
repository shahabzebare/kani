<?php

declare(strict_types=1);

namespace Modules\Grades\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Models\GradeEvent;

/**
 * @extends Builder<GradeEvent>
 */
final class GradeEventQuery extends Builder
{
    public function inCourse(int $courseId): self
    {
        return $this->where('course_id', $courseId);
    }

    /**
     * The lines that come after this one when the newest is first.
     */
    public function before(int $id): self
    {
        return $this->whereRaw('(occurred_at, id) < (SELECT occurred_at, id FROM grade_events WHERE id = ?)', [$id]);
    }

    /**
     * Marks that replaced or removed another one.
     */
    public function revisions(): self
    {
        return $this->whereNotNull('old_value')->whereIn('event_type', [
            GradeEventType::MarkSet, GradeEventType::MarkCleared, GradeEventType::OverrideSet, GradeEventType::OverrideCleared,
            GradeEventType::AbsentSet, GradeEventType::MaxRescaled,
        ]);
    }
}
