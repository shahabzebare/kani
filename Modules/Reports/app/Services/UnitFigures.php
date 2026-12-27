<?php

declare(strict_types=1);

namespace Modules\Reports\Services;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\Cache;
use Modules\Grades\Enums\TotalKind;
use Modules\Reports\Data\CourseMissingData;
use Modules\Reports\Data\CourseSpreadData;
use Modules\Reports\ReadModels\CourseSets;
use Modules\Reports\ReadModels\CourseSpreads;
use Modules\Reports\ReadModels\MissingWork;
use Modules\Users\Data\Reach;

/**
 * Figures of many courses, kept for some minutes so that the next page of a list doesn't calculate them again. They
 * hold numbers of whole courses and no person. Who may see them is checked on every visit, before they are read.
 */
final readonly class UnitFigures
{
    private const int KEPT_MINUTES = 5;

    public function __construct(
        private OneAtATime $oneAtATime,
        private CourseSets $courses,
        private MissingWork $work,
        private CourseSpreads $spreads,
    ) {}

    /**
     * @return array{rows: list<CourseMissingData>, at: string}
     */
    public function missing(Reach $scope, int $termId): array
    {
        $kept = $this->keep("missing:{$termId}", $scope, fn (): array => $this->work->byCourse($this->courses->ofTerm($scope, $termId)));

        return ['at' => $kept['at'], 'rows' => array_map(CourseMissingData::from(...), $kept['rows'])];
    }

    /**
     * @return array{rows: list<CourseSpreadData>, at: string}
     */
    public function spreads(Reach $scope, int $termId, TotalKind $kind): array
    {
        $kept = $this->keep("grades:{$termId}:{$kind->value}", $scope, fn (): array => $this->spreads->byCourse($this->courses->ofTerm($scope, $termId), $kind));

        return ['at' => $kept['at'], 'rows' => array_map(CourseSpreadData::from(...), $kept['rows'])];
    }

    /**
     * @param  Closure(): list<CourseMissingData|CourseSpreadData>  $read
     * @return array{rows: list<array<mixed>>, at: string}
     */
    private function keep(string $name, Reach $scope, Closure $read): array
    {
        $units = $scope->orgUnitIds;
        sort($units);
        $place = $scope->everywhere ? 'all' : hash('sha256', implode(',', $units));

        return Cache::remember("reports:{$name}:{$place}", self::KEPT_MINUTES * 60, fn (): array => [
            'at' => CarbonImmutable::now()->toIso8601String(),
            'rows' => array_map(fn (CourseMissingData|CourseSpreadData $row): array => $row->toArray(), $this->oneAtATime->run($read)),
        ]);
    }
}
