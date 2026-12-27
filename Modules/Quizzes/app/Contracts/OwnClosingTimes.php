<?php

declare(strict_types=1);

namespace Modules\Quizzes\Contracts;

use Illuminate\Database\Query\Builder;

/**
 * When quizzes close for the students who have other times than the class, for the queries of other modules.
 */
interface OwnClosingTimes
{
    /**
     * One row for each quiz and student with an extension, with columns id, user_id and closes_at. The time can be
     * earlier than that of the class, and null for a quiz that never closes.
     *
     * @param  Builder  $courses  a query for course ids
     */
    public function inCourses(Builder $courses): Builder;
}
