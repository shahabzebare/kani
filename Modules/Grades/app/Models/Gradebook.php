<?php

declare(strict_types=1);

namespace Modules\Grades\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Grades\Database\Factories\GradebookFactory;
use Modules\Grades\Queries\GradebookQuery;

/**
 * The gradebook of one course.
 *
 * @property-read int $course_id
 * @property-read int|null $letter_scheme_id null for the university's default
 * @property-read numeric-string $max_points
 * @property-read numeric-string|null $pass_percent
 * @property-read int $display_decimals
 * @property-read bool $allow_over_max
 * @property-read int $rules_version
 * @property-read int $input_version goes up with every change that can move a total
 * @property-read int $results_version the input version that every stored total includes
 * @property-read CarbonImmutable|null $results_computed_at
 * @property-read string|null $results_error
 *
 * @method static GradebookQuery query()
 */
#[UseEloquentBuilder(GradebookQuery::class)]
#[UseFactory(GradebookFactory::class)]
#[WithoutIncrementing]
final class Gradebook extends Model
{
    /** @use HasFactory<GradebookFactory> */
    use HasFactory;

    protected $primaryKey = 'course_id';

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'max_points' => 'decimal:3',
            'pass_percent' => 'decimal:4',
            'allow_over_max' => 'boolean',
            'results_computed_at' => 'immutable_datetime',
        ];
    }
}
