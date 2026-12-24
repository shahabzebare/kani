<?php

declare(strict_types=1);

namespace Modules\Assignments\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Assignments\Database\Factories\AssignmentParticipantStateFactory;
use Modules\Assignments\Queries\AssignmentParticipantStateQuery;

/**
 * What a teacher has set for one student in one assignment.
 *
 * @property-read int $assignment_id
 * @property-read int $student_id
 * @property-read CarbonImmutable|null $locked_at
 *
 * @method static AssignmentParticipantStateQuery query()
 */
#[UseEloquentBuilder(AssignmentParticipantStateQuery::class)]
#[UseFactory(AssignmentParticipantStateFactory::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class AssignmentParticipantState extends Model
{
    /** @use HasFactory<AssignmentParticipantStateFactory> */
    use HasFactory;

    protected $primaryKey = 'student_id';

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return ['locked_at' => 'immutable_datetime'];
    }
}
