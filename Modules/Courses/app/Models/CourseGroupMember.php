<?php

declare(strict_types=1);

namespace Modules\Courses\Models;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Courses\Database\Factories\CourseGroupMemberFactory;
use Modules\Courses\Queries\CourseGroupMemberQuery;

/**
 * Its key has two columns, so rows are written with the query builder. A person who leaves the course keeps the row, and
 * is back in the group when they come back.
 *
 * @property-read int $group_id
 * @property-read int $course_member_id
 * @property-read int $course_id
 *
 * @method static CourseGroupMemberQuery query()
 */
#[UseEloquentBuilder(CourseGroupMemberQuery::class)]
#[UseFactory(CourseGroupMemberFactory::class)]
#[WithoutIncrementing]
final class CourseGroupMember extends Model
{
    /** @use HasFactory<CourseGroupMemberFactory> */
    use HasFactory;

    public const null UPDATED_AT = null;

    protected $primaryKey = 'course_member_id';
}
