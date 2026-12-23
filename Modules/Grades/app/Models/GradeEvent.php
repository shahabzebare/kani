<?php

declare(strict_types=1);

namespace Modules\Grades\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Grades\Database\Factories\GradeEventFactory;
use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Queries\GradeEventQuery;

/**
 * One line of the grade history. The database refuses to change or delete it.
 *
 * @property-read int $id
 * @property-read CarbonImmutable $occurred_at
 * @property-read int $course_id
 * @property-read int|null $grade_item_id
 * @property-read int|null $user_id the student
 * @property-read int|null $actor_id null when no person did it
 * @property-read string $actor_role
 * @property-read string $source
 * @property-read GradeEventType $event_type
 * @property-read array<string, mixed>|null $old_value
 * @property-read array<string, mixed>|null $new_value
 * @property-read string|null $reason
 *
 * @method static GradeEventQuery query()
 */
#[UseEloquentBuilder(GradeEventQuery::class)]
#[UseFactory(GradeEventFactory::class)]
#[WithoutTimestamps]
final class GradeEvent extends Model
{
    /** @use HasFactory<GradeEventFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'occurred_at' => 'immutable_datetime',
            'event_type' => GradeEventType::class,
            'old_value' => 'array',
            'new_value' => 'array',
        ];
    }
}
