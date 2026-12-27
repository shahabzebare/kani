<?php

declare(strict_types=1);

namespace Modules\Assignments\Contracts;

use Illuminate\Database\Query\Builder;

/**
 * When assignments are due for the students who got more time than the class, for the queries of other modules.
 */
interface OwnDueDates
{
    /**
     * One row for each assignment and student with an extension, with columns id, user_id and due_at.
     *
     * @param  Builder  $courses  a query for course ids
     */
    public function inCourses(Builder $courses): Builder;
}
