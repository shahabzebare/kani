<?php

declare(strict_types=1);

namespace Modules\Grades\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Grades\Database\Factories\GradeEntryFactory;
use Modules\Grades\Enums\ActivityMarkStatus;
use Modules\Grades\Queries\GradeEntryQuery;

/**
 * Everything one student has in one column. Its key has two columns, so rows are written with the query builder.
 *
 * @property-read int $grade_item_id
 * @property-read int $user_id
 * @property-read numeric-string|null $activity_points
 * @property-read ActivityMarkStatus|null $activity_status
 * @property-read CarbonImmutable|null $activity_released_at
 * @property-read numeric-string|null $locked_points
 * @property-read numeric-string|null $manual_points
 * @property-read numeric-string|null $override_points
 * @property-read string|null $override_reason
 * @property-read int|null $overridden_by
 * @property-read CarbonImmutable|null $overridden_at
 * @property-read numeric-string|null $activity_points_at_override
 * @property-read bool $is_excluded
 * @property-read string|null $excluded_reason
 * @property-read bool $exclusion_reason_visible
 * @property-read bool $is_withheld
 * @property-read string|null $withheld_reason
 * @property-read string|null $mark_flag "absent" or null
 * @property-read string|null $feedback
 * @property-read int $version
 * @property-read int|null $updated_by
 *
 * @method static GradeEntryQuery query()
 */
#[UseEloquentBuilder(GradeEntryQuery::class)]
#[UseFactory(GradeEntryFactory::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class GradeEntry extends Model
{
    /** @use HasFactory<GradeEntryFactory> */
    use HasFactory;

    protected $primaryKey = 'grade_item_id';

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'activity_points' => 'decimal:3',
            'activity_status' => ActivityMarkStatus::class,
            'activity_released_at' => 'immutable_datetime',
            'locked_points' => 'decimal:3',
            'manual_points' => 'decimal:3',
            'override_points' => 'decimal:3',
            'overridden_at' => 'immutable_datetime',
            'activity_points_at_override' => 'decimal:3',
            'is_excluded' => 'boolean',
            'exclusion_reason_visible' => 'boolean',
            'is_withheld' => 'boolean',
        ];
    }
}
