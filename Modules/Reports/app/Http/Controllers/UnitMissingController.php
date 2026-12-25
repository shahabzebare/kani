<?php

declare(strict_types=1);

namespace Modules\Reports\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Data\PageLinksData;
use Modules\Reports\Data\CourseMissingData;
use Modules\Reports\Data\ReportFileData;
use Modules\Reports\Data\UnitFilterData;
use Modules\Reports\Enums\ReportKind;
use Modules\Reports\ReadModels\Terms;
use Modules\Reports\Services\ReportSheet;
use Modules\Reports\Services\UnitFigures;
use Modules\Reports\Services\UnitReports;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final readonly class UnitMissingController
{
    public const int PER_PAGE = 50;

    public function __construct(
        private UnitReports $reports,
        private UnitFigures $figures,
    ) {}

    public function show(UnitFilterData $filter, Terms $terms): Response
    {
        $scope = $this->reports->scope(ReportKind::Missing, $filter->unit);
        $term = $this->reports->termId($filter);
        $found = $this->figures->missing($scope, $term);

        return Inertia::render('Reports::UnitMissing', [
            ...$this->reports->frame(ReportKind::Missing, $filter),
            'terms' => $terms->all(),
            'term' => $term,
            'calculatedAt' => $found['at'],
            'rows' => array_map(fn (CourseMissingData $row): array => [
                ...$row->toArray(),
                'url' => route('courses.reports.missing', $row->id, false),
            ], array_slice($found['rows'], ($filter->page - 1) * self::PER_PAGE, self::PER_PAGE)),
            'pages' => new PageLinksData($filter->page, self::PER_PAGE, count($found['rows'])),
        ]);
    }

    public function export(UnitFilterData $filter, ReportSheet $sheet): BinaryFileResponse
    {
        $scope = $this->reports->scopeToExport(ReportKind::Missing, $filter->unit);

        return $sheet->download(new ReportFileData(
            name: 'not-handed-in',
            title: __('reports.missing.title'),
            about: $this->reports->place(ReportKind::Missing, $filter->unit),
            meaning: __('reports.missing.meaning'),
            headings: [__('reports.code'), __('reports.course'), __('reports.students'), __('reports.missing.activities'), __('reports.missing.expected'), __('reports.missing.count'), __('reports.missing.behind')],
            rows: array_map(
                fn (CourseMissingData $row): array => [$row->code, $row->title, $row->students, $row->activities, $row->expected, $row->missing, $row->behind],
                $this->figures->missing($scope, $this->reports->termId($filter))['rows'],
            ),
        ));
    }
}
