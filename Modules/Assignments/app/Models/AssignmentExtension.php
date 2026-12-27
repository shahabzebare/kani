<?php

declare(strict_types=1);

namespace Modules\Assignments\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Modules\Assignments\Queries\AssignmentExtensionQuery;

/**
 * A later due date for one student or for one group. ExtendedDates decides which one counts.
 *
 * @property-read int $id
 * @property-read int $assignment_id
 * @property-read int $course_id
 * @property-read int|null $student_id
 * @property-read int|null $group_id
 * @property-read CarbonImmutable $due_at
 * @property-read string $reason
 * @property-read int|null $updated_by
 * @property-read CarbonImmutable $updated_at
 *
 * @method static AssignmentExtensionQuery query()
 */
#[UseEloquentBuilder(AssignmentExtensionQuery::class)]
final class AssignmentExtension extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return ['due_at' => 'immutable_datetime'];
    }
}
