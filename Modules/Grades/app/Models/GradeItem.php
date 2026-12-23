<?php

declare(strict_types=1);

namespace Modules\Grades\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Grades\Database\Factories\GradeItemFactory;
use Modules\Grades\Enums\ReleaseState;
use Modules\Grades\Queries\GradeItemQuery;

/**
 * One column of a gradebook: an activity, or something a teacher marks by hand.
 *
 * @property-read int $id
 * @property-read int $course_id
 * @property-read int $category_id
 * @property-read int|null $content_item_id null for a column made by hand
 * @property-read array<string, string>|null $name one entry per language, null for an activity
 * @property-read string|null $code
 * @property-read numeric-string $max_points
 * @property-read numeric-string|null $pass_points
 * @property-read numeric-string|null $weight its share of a weighted category
 * @property-read bool $is_extra_credit
 * @property-read bool $counts_towards_total
 * @property-read ReleaseState $release_state
 * @property-read CarbonImmutable|null $release_at
 * @property-read CarbonImmutable|null $locked_at
 * @property-read CarbonImmutable|null $lock_at
 * @property-read int $position
 * @property-read CarbonImmutable|null $deleted_at
 *
 * @method static GradeItemQuery query()
 */
#[UseEloquentBuilder(GradeItemQuery::class)]
#[UseFactory(GradeItemFactory::class)]
final class GradeItem extends Model
{
    /** @use HasFactory<GradeItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'name' => 'array',
            'max_points' => 'decimal:3',
            'pass_points' => 'decimal:3',
            'weight' => 'decimal:4',
            'is_extra_credit' => 'boolean',
            'counts_towards_total' => 'boolean',
            'release_state' => ReleaseState::class,
            'release_at' => 'immutable_datetime',
            'locked_at' => 'immutable_datetime',
            'lock_at' => 'immutable_datetime',
            'deleted_at' => 'immutable_datetime',
        ];
    }
}
