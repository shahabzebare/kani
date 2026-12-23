<?php

declare(strict_types=1);

namespace Modules\Courses\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Courses\Database\Factories\CourseMemberFactory;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Queries\CourseMemberQuery;

/**
 * @property-read int $id
 * @property-read int $course_id
 * @property-read int $user_id
 * @property-read CourseRole $role
 * @property-read MemberStatus $status
 * @property-read string|null $status_reason
 * @property-read CarbonImmutable|null $starts_at
 * @property-read CarbonImmutable|null $ends_at
 * @property-read CarbonImmutable|null $last_accessed_at
 * @property-read CarbonImmutable $created_at
 * @property-read int|null $people see MemberList::counts()
 *
 * @method static CourseMemberQuery query()
 */
#[UseEloquentBuilder(CourseMemberQuery::class)]
#[UseFactory(CourseMemberFactory::class)]
final class CourseMember extends Model
{
    /** @use HasFactory<CourseMemberFactory> */
    use HasFactory;

    /**
     * @return HasMany<CourseMemberSource, $this>
     */
    public function sources(): HasMany
    {
        return $this->hasMany(CourseMemberSource::class);
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'role' => CourseRole::class,
            'status' => MemberStatus::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'last_accessed_at' => 'immutable_datetime',
        ];
    }
}
