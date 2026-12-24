<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Modules\Grades\Models\Gradebook;
use Modules\Grades\Services\OutlineReader;
use Modules\Grades\Services\Roster;
use Modules\Grades\Services\StudentTotals;

/**
 * Calculates the totals of everyone in a course.
 */
final readonly class RecomputeCourse
{
    public function __construct(
        private OutlineReader $outlines,
        private Roster $roster,
        private StudentTotals $totals,
    ) {}

    /**
     * @return bool whether the totals are up to date. False when something changed in the meantime.
     */
    public function handle(int $courseId): bool
    {
        // The version is read before the marks, so the totals never claim to include a change they missed.
        $gradebook = Gradebook::query()->find($courseId);

        if (! $gradebook instanceof Gradebook) {
            return true;
        }

        $version = $gradebook->input_version;
        $this->totals->store($this->outlines->read($gradebook), $this->roster->everyone($courseId), $version);

        Gradebook::query()->whereKey($courseId)->where('results_version', '<=', $version)
            ->update(['results_version' => $version, 'results_computed_at' => now(), 'results_error' => null]);

        return Gradebook::query()->whereKey($courseId)->where('input_version', '>', $version)->doesntExist();
    }
}
