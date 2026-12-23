<?php

declare(strict_types=1);

namespace Modules\Grades\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Grades\Database\Factories\GradeCategoryFactory;
use Modules\Grades\Enums\Aggregation;
use Modules\Grades\Enums\ReleaseState;
use Modules\Grades\Queries\GradeCategoryQuery;

/**
 * A group of columns. The one without a parent is the course itself.
 *
 * @property-read int $id
 * @property-read int $course_id
 * @property-read int|null $parent_id
 * @property-read array<string, string> $name one entry per language
 * @property-read Aggregation $aggregation
 * @property-read numeric-string|null $weight its share of a weighted parent
 * @property-read int $drop_lowest
 * @property-read int $position
 * @property-read ReleaseState $release_state
 * @property-read CarbonImmutable|null $release_at
 *
 * @method static GradeCategoryQuery query()
 */
#[UseEloquentBuilder(GradeCategoryQuery::class)]
#[UseFactory(GradeCategoryFactory::class)]
final class GradeCategory extends Model
{
    /** @use HasFactory<GradeCategoryFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'name' => 'array',
            'aggregation' => Aggregation::class,
            'weight' => 'decimal:4',
            'release_state' => ReleaseState::class,
            'release_at' => 'immutable_datetime',
        ];
    }
}
