<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Illuminate\Support\Facades\DB;
use Modules\Core\Enums\Locale;
use Modules\Grades\Enums\Aggregation;
use Modules\Grades\Jobs\RecomputeGradebook;
use Modules\Grades\Models\Gradebook;
use Modules\Grades\Models\GradeCategory;

final readonly class Gradebooks
{
    /**
     * The gradebook of a course. The first one who needs it makes it, with a top category.
     */
    public function open(int $courseId): Gradebook
    {
        return Gradebook::query()->find($courseId) ?? DB::transaction(function () use ($courseId): Gradebook {
            // Two people may come first. The second waits here until the first has made the category too.
            if (Gradebook::query()->insertOrIgnore(['course_id' => $courseId]) === 1) {
                GradeCategory::query()->insert([
                    'course_id' => $courseId,
                    'name' => json_encode([Locale::English->value => 'Course'], JSON_THROW_ON_ERROR),
                    'aggregation' => Aggregation::Points->value,
                ]);
            }

            return Gradebook::query()->findOrFail($courseId);
        });
    }

    /**
     * Marks every total of the course as out of date and queues a new calculation.
     *
     * Call it as the last thing in a transaction: it locks the gradebook until the commit.
     */
    public function changed(int $courseId): void
    {
        Gradebook::query()->whereKey($courseId)->increment('input_version');
        dispatch(new RecomputeGradebook($courseId))->afterCommit();
    }
}
