<?php

declare(strict_types=1);

namespace Modules\Courses\Models;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Courses\Database\Factories\CourseGroupFactory;
use Modules\Courses\Queries\CourseGroupQuery;

/**
 * Some of the people of one course, such as a section or a lab group. A person can be in several.
 *
 * @property-read int $id
 * @property-read int $course_id
 * @property-read string $name
 * @property-read bool|null $is_own see CourseGroupQuery::withOwn()
 *
 * @method static CourseGroupQuery query()
 */
#[UseEloquentBuilder(CourseGroupQuery::class)]
#[UseFactory(CourseGroupFactory::class)]
final class CourseGroup extends Model
{
    /** @use HasFactory<CourseGroupFactory> */
    use HasFactory;
}
