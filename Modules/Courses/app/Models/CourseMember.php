<?php

declare(strict_types=1);

namespace Modules\Courses\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Courses\Database\Factories\CourseMemberFactory;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberSource;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Queries\CourseMemberQuery;

/**
 * @property-read int $id
 * @property-read int $course_id
 * @property-read int $user_id
 * @property-read CourseRole $role
 * @property-read MemberSource $role_managed_by who decides the role: staff, or the student system
 * @property-read MemberStatus $status
 * @property-read string|null $status_reason
 * @property-read CarbonImmutable|null $starts_at
 * @property-read CarbonImmutable|null $ends_at
 * @property-read CarbonImmutable|null $last_accessed_at
 * @property-read CarbonImmutable $created_at
 * @property-read int $group_id only after CourseMemberQuery::joinGroups()
 * @property-read int|null $people see MemberList::counts() and GroupList::rows()
 *
 * @method static CourseMemberQuery query()
 */
#[UseEloquentBuilder(CourseMemberQuery::class)]
#[UseFactory(CourseMemberFactory::class)]
final class CourseMember extends Model
{
    /** @use HasFactory<CourseMemberFactory> */
    use HasFactory;

    /** The status reason of a member whom the student system no longer lists. */
    public const string REMOVED_BY_STUDENT_SYSTEM = 'sis_removed';

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'role' => CourseRole::class,
            'role_managed_by' => MemberSource::class,
            'status' => MemberStatus::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'last_accessed_at' => 'immutable_datetime',
        ];
    }
}
