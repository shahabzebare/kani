<?php

declare(strict_types=1);

namespace Modules\Reports\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Data\PageLinksData;
use Modules\Reports\Data\CourseSpreadData;
use Modules\Reports\Data\ReportFileData;
use Modules\Reports\Data\UnitFilterData;
use Modules\Reports\Enums\ReportKind;
use Modules\Reports\ReadModels\Terms;
use Modules\Reports\Services\ReportSheet;
use Modules\Reports\Services\UnitFigures;
use Modules\Reports\Services\UnitReports;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final readonly class UnitGradesController
{
    public const int PER_PAGE = 50;

    public function __construct(
        private UnitReports $reports,
        private UnitFigures $figures,
    ) {}

    public function show(UnitFilterData $filter, Terms $terms): Response
    {
        $scope = $this->reports->scope(ReportKind::Grades, $filter->unit);
        $term = $this->reports->termId($filter);
        $found = $this->figures->spreads($scope, $term, $filter->total);

        return Inertia::render('Reports::UnitGrades', [
            ...$this->reports->frame(ReportKind::Grades, $filter),
            'terms' => $terms->all(),
            'term' => $term,
            'total' => $filter->total,
            'calculatedAt' => $found['at'],
            'rows' => array_map(fn (CourseSpreadData $row): array => [
                ...$row->toArray(),
                'url' => route('courses.reports.grades', ['course' => $row->id, 'total' => $filter->total->value], false),
            ], array_slice($found['rows'], ($filter->page - 1) * self::PER_PAGE, self::PER_PAGE)),
            'pages' => new PageLinksData($filter->page, self::PER_PAGE, count($found['rows'])),
        ]);
    }

    public function export(UnitFilterData $filter, ReportSheet $sheet): BinaryFileResponse
    {
        $scope = $this->reports->scopeToExport(ReportKind::Grades, $filter->unit);

        return $sheet->download(new ReportFileData(
            name: 'grades',
            title: __('reports.grades.title'),
            about: $this->reports->place(ReportKind::Grades, $filter->unit).' · '.__("reports.grades.{$filter->total->value}"),
            meaning: __('reports.grades.meaning'),
            headings: [__('reports.code'), __('reports.course'), __('reports.students'), __('reports.grades.marked'), __('reports.grades.average').' %', __('reports.grades.median').' %', __('reports.grades.passed')],
            rows: array_map(
                fn (CourseSpreadData $row): array => [$row->code, $row->title, $row->students, $row->marked, round($row->average, 2), round($row->median, 2), $row->passed],
                $this->figures->spreads($scope, $this->reports->termId($filter), $filter->total)['rows'],
            ),
        ));
    }
}
