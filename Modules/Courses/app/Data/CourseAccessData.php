<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Illuminate\Auth\Access\AuthorizationException;
use Modules\Courses\Enums\CourseRole;
use Modules\Users\Enums\Ability;
use Spatie\LaravelData\Data;

/**
 * A course that a person may open, and what they may do in it.
 */
final class CourseAccessData extends Data
{
    /**
     * @param  list<Ability>  $abilities
     */
    public function __construct(
        public readonly int $courseId,
        public readonly int $orgUnitId,
        public readonly string $code,
        public readonly string $title,
        /** Null for staff who are not in the course. */
        public readonly ?CourseRole $role,
        /** False for a course only its staff can open. */
        public readonly bool $isVisible,
        /** Archived courses can be read and not changed. */
        public readonly bool $isArchived,
        public readonly array $abilities,
    ) {}

    public function can(Ability $ability): bool
    {
        return in_array($ability, $this->abilities, true);
    }

    /**
     * @throws AuthorizationException which answers with a 403 page
     */
    public function authorize(Ability $ability): void
    {
        throw_unless($this->can($ability), AuthorizationException::class);
    }
}
