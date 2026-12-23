<?php

declare(strict_types=1);

namespace Modules\Courses\Models;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Courses\Database\Factories\CourseMemberSourceFactory;
use Modules\Courses\Enums\MemberSource;
use Modules\Courses\Queries\CourseMemberSourceQuery;

/**
 * One reason why a person is in a course. Its key has several columns, so rows are written with the query builder.
 *
 * @property-read int $course_member_id
 * @property-read MemberSource $source
 * @property-read string $source_ref
 *
 * @method static CourseMemberSourceQuery query()
 */
#[UseEloquentBuilder(CourseMemberSourceQuery::class)]
#[UseFactory(CourseMemberSourceFactory::class)]
#[WithoutIncrementing]
final class CourseMemberSource extends Model
{
    /** @use HasFactory<CourseMemberSourceFactory> */
    use HasFactory;

    public const null UPDATED_AT = null;

    protected $primaryKey = 'course_member_id';

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return ['source' => MemberSource::class];
    }
}
