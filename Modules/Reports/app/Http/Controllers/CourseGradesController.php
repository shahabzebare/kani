<?php

declare(strict_types=1);

namespace Modules\Reports\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Data\PageLinksData;
use Modules\Grades\Contracts\ClassMarks;
use Modules\Grades\Data\ClassColumnData;
use Modules\Grades\Data\ClassMarksData;
use Modules\Grades\Data\StudentMarkData;
use Modules\Reports\Data\GradesFilterData;
use Modules\Reports\Data\ReportFileData;
use Modules\Reports\Enums\ReportKind;
use Modules\Reports\Services\CourseReports;
use Modules\Reports\Services\People;
use Modules\Reports\Services\ReportSheet;
use Modules\Reports\Services\Spread;
use Modules\Users\Enums\Ability;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final readonly class CourseGradesController
{
    public const int PER_PAGE = 50;

    public function __construct(
        private CourseReports $reports,
        private ClassMarks $marks,
        private Spread $spread,
        private People $people,
    ) {}

    public function show(int $course, GradesFilterData $filter): Response
    {
        $access = $this->reports->open($course, ReportKind::Grades);
        $class = $this->read($course, $filter);
        $marks = $this->spread->students($class, $filter->band);
        $rows = array_slice($marks, ($filter->page - 1) * self::PER_PAGE, self::PER_PAGE);
        $people = $this->people->named(
            array_map(fn (StudentMarkData $mark): int => $mark->userId, $rows),
            $access->can(Ability::ViewMemberIdentity),
            fn (int $id): string => route('grades.student', [$course, $id], false),
        );

        return Inertia::render('Reports::CourseGrades', [
            ...$this->reports->frame($access, ReportKind::Grades),
            'filter' => ['column' => $filter->column, 'total' => $filter->total, 'band' => $filter->band],
            'columns' => $class->columns,
            'isUpdating' => $class->isUpdating,
            'spread' => $this->spread->of($class),
            'bands' => $this->spread->bands($class),
            'rows' => array_map(fn (StudentMarkData $mark): array => [
                'person' => $people[$mark->userId],
                'percent' => $mark->percent,
                'letter' => $class->bands[$mark->band ?? -1]->label ?? null,
                'isPass' => $mark->isPass,
            ], $rows),
            'pages' => new PageLinksData($filter->page, self::PER_PAGE, count($marks)),
        ]);
    }

    public function export(int $course, GradesFilterData $filter, ReportSheet $sheet): BinaryFileResponse
    {
        $access = $this->reports->openToExport($course, ReportKind::Grades);
        $isIdentified = $access->can(Ability::ViewMemberIdentity);
        $class = $this->read($course, $filter);
        $marks = $this->spread->students($class, $filter->band);
        $people = $this->people->named(array_map(fn (StudentMarkData $mark): int => $mark->userId, $marks), $isIdentified);
        $column = array_find($class->columns, fn (ClassColumnData $column): bool => $column->id === $filter->column);

        return $sheet->download(new ReportFileData(
            name: "grades-{$access->code}",
            title: __('reports.grades.title'),
            about: implode(' · ', array_filter([$access->code, $access->title, $column->title ?? __("reports.grades.{$filter->total->value}"), $class->bands[$filter->band ?? -1]->label ?? null])),
            meaning: __('reports.grades.meaning'),
            headings: [__('reports.number'), __('reports.student'), '%', __('reports.grades.letter'), __('reports.grades.result')],
            rows: array_map(fn (StudentMarkData $mark): array => [
                $people[$mark->userId]->studentNumber,
                $people[$mark->userId]->name,
                round($mark->percent, 2),
                $class->bands[$mark->band ?? -1]->label ?? null,
                $this->result($mark->isPass),
            ], $marks),
        ));
    }

    private function result(?bool $isPass): ?string
    {
        if ($isPass === null) {
            return null;
        }

        return __($isPass ? 'reports.grades.passed' : 'reports.grades.failed');
    }

    private function read(int $courseId, GradesFilterData $filter): ClassMarksData
    {
        if ($filter->column !== null) {
            return $this->marks->column($courseId, $filter->column) ?? abort(404);
        }

        return $this->marks->total($courseId, $filter->total) ?? new ClassMarksData([], 0, [], [], false);
    }
}
