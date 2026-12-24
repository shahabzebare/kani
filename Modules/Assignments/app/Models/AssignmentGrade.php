<?php

declare(strict_types=1);

namespace Modules\Assignments\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Assignments\Database\Factories\AssignmentGradeFactory;
use Modules\Assignments\Queries\AssignmentGradeQuery;

/**
 * @property-read int $id
 * @property-read int $submission_id
 * @property-read int $assignment_id
 * @property-read int $student_id
 * @property-read int $attempt
 * @property-read float|null $points as the grader typed them
 * @property-read int|null $late_by_seconds what the penalty is based on
 * @property-read float $penalty_percent
 * @property-read float $penalty_points
 * @property-read float|null $final_points after the late penalty
 * @property-read int|null $penalty_policy_id
 * @property-read string|null $feedback_html cleaned HTML
 * @property-read int|null $graded_by
 * @property-read CarbonImmutable|null $graded_at
 * @property-read CarbonImmutable|null $released_at null while the student can't see it
 * @property-read int $version
 * @property-read AssignmentSubmission $submission
 *
 * @method static AssignmentGradeQuery query()
 */
#[UseEloquentBuilder(AssignmentGradeQuery::class)]
#[UseFactory(AssignmentGradeFactory::class)]
final class AssignmentGrade extends Model
{
    /** @use HasFactory<AssignmentGradeFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<AssignmentSubmission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(AssignmentSubmission::class, 'submission_id');
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'points' => 'float',
            'penalty_percent' => 'float',
            'penalty_points' => 'float',
            'final_points' => 'float',
            'graded_at' => 'immutable_datetime',
            'released_at' => 'immutable_datetime',
        ];
    }
}
