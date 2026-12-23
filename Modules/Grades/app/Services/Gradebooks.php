<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Closure;
use Illuminate\Support\Facades\DB;
use Modules\Core\Enums\Locale;
use Modules\Grades\Enums\Aggregation;
use Modules\Grades\Jobs\RecomputeGradebook;
use Modules\Grades\Models\Gradebook;
use Modules\Grades\Models\GradeCategory;

final readonly class Gradebooks
{
    public function __construct(
        private OutlineReader $outlines,
        private StudentTotals $totals,
    ) {}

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
     * Changes the structure of a gradebook: one person at a time, all of it or nothing, and new totals afterwards.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $change
     * @return TResult
     */
    public function edit(int $courseId, Closure $change): mixed
    {
        $this->open($courseId);

        return DB::transaction(function () use ($courseId, $change): mixed {
            // Others wait here. Saving marks and totals doesn't need this row, so it goes on.
            GradeCategory::query()->root($courseId)->lock('for no key update')->sole();
            $result = $change();
            $this->changed($courseId);

            return $result;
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

    /**
     * Marks of these students changed. Their totals are right as soon as this returns, and the others stay valid.
     *
     * Call it as the last thing in a transaction, like changed().
     *
     * @param  list<int>  $userIds
     */
    public function marksChanged(int $courseId, array $userIds): void
    {
        // Nobody else is out of date if nobody was before.
        Gradebook::query()->whereKey($courseId)->update([
            'input_version' => DB::raw('input_version + 1'),
            'results_version' => DB::raw('CASE WHEN results_version = input_version THEN input_version + 1 ELSE results_version END'),
        ]);

        $gradebook = Gradebook::query()->findOrFail($courseId);
        $this->totals->store($this->outlines->read($gradebook), $userIds, $gradebook->input_version);
    }
}
