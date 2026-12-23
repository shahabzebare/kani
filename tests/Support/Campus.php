<?php

declare(strict_types=1);

namespace Tests\Support;

use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseMember;
use Modules\Courses\Models\CourseSection;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\User;

/**
 * Courses and the people in them, for tests of any module.
 */
final class Campus
{
    /**
     * A visible course with its general section, in the university itself unless you name a unit.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function course(array $attributes = []): Course
    {
        return Course::factory()->createOne(['org_unit_id' => self::university()->id, ...$attributes]);
    }

    /**
     * There is only one, so this takes the one your test has made already.
     */
    public static function university(): OrgUnit
    {
        return OrgUnit::query()->whereNull('parent_id')->first() ?? OrgUnit::factory()->createOne();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function section(Course $course, array $attributes = []): CourseSection
    {
        return CourseSection::factory()->in($course)->createOne($attributes)->refresh();
    }

    /**
     * @param  array<string, mixed>  $membership
     */
    public static function member(Course $course, CourseRole $role, array $membership = []): User
    {
        $user = User::factory()->createOne();
        CourseMember::factory()->createOne(['course_id' => $course->id, 'user_id' => $user->id, 'role' => $role, ...$membership]);

        return $user;
    }
}
