<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Closure;
use Illuminate\Support\Facades\DB;
use Modules\Courses\Models\Course;

/**
 * Runs every change to what the course page shows.
 *
 * The lock on the course puts changes in a row, so two teachers who move things at the same time never end up with
 * two items in one place. The new version makes everyone's cached outline out of date in the same commit.
 */
final readonly class CourseStructure
{
    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $change
     * @return TResult
     */
    public function change(int $courseId, Closure $change): mixed
    {
        return DB::transaction(function () use ($courseId, $change): mixed {
            Course::query()->whereKey($courseId)->increment('structure_version');

            return $change();
        });
    }
}
