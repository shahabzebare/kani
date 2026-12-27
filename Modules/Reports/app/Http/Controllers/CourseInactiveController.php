<?php

declare(strict_types=1);

namespace Modules\Reports\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Contracts\CourseMembers;
use Modules\Courses\Data\PageLinksData;
use Modules\Courses\Enums\CourseRole;
use Modules\Reports\Data\InactiveFilterData;
use Modules\Reports\Data\InactiveStudentData;
use Modules\Reports\Data\ReportFileData;
use Modules\Reports\Enums\ReportKind;
use Modules\Reports\ReadModels\CourseSets;
use Modules\Reports\ReadModels\InactiveStudents;
use Modules\Reports\Services\CourseReports;
use Modules\Reports\Services\People;
use Modules\Reports\Services\Quiet;
use Modules\Reports\Services\ReportSheet;
use Modules\Users\Enums\Ability;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final readonly class CourseInactiveController
{
    public const int PER_PAGE = 50;

    public function __construct(
        private CourseReports $reports,
        private InactiveStudents $inactive,
        private CourseSets $courses,
        private Quiet $quiet,
        private People $people,
    ) {}

    public function show(int $course, InactiveFilterData $filter, CourseMembers $members): Response
    {
        $access = $this->reports->open($course, ReportKind::Inactive);
        $page = $this->inactive->since($this->quiet->since($filter->days), $this->courses->one($course), self::PER_PAGE, ($filter->page - 1) * self::PER_PAGE);
        $people = $this->people->named(
            array_map(fn (InactiveStudentData $row): int => $row->userId, $page['rows']),
            true,
            $access->can(Ability::ViewGradebook) ? fn (int $id): string => route('grades.student', [$course, $id], false) : null,
        );

        return Inertia::render('Reports::CourseInactive', [
            ...$this->reports->frame($access, ReportKind::Inactive),
            'days' => $filter->days,
            // Then the list says nothing: nobody has a reason to visit.
            'isOver' => $this->courses->isOver($course),
            'students' => count($members->activeIds($course, CourseRole::Student)),
            'rows' => array_map(fn (InactiveStudentData $row): array => ['person' => $people[$row->userId], 'lastActiveAt' => $row->lastActiveAt], $page['rows']),
            'pages' => new PageLinksData($filter->page, self::PER_PAGE, $page['total']),
        ]);
    }

    public function export(int $course, InactiveFilterData $filter, ReportSheet $sheet): BinaryFileResponse
    {
        $access = $this->reports->openToExport($course, ReportKind::Inactive);
        $rows = $this->inactive->since($this->quiet->since($filter->days), $this->courses->one($course))['rows'];
        $people = $this->people->named(array_map(fn (InactiveStudentData $row): int => $row->userId, $rows), true);

        return $sheet->download(new ReportFileData(
            name: "inactive-{$filter->days->value}d-{$access->code}",
            title: __('reports.inactive.title'),
            about: "{$access->code} · {$access->title}",
            meaning: __('reports.inactive.meaning', ['days' => $filter->days->value]),
            headings: [__('reports.number'), __('reports.student'), __('reports.inactive.last')],
            rows: array_map(fn (InactiveStudentData $row): array => [
                $people[$row->userId]->studentNumber,
                $people[$row->userId]->name,
                $this->quiet->lastActive($row->lastActiveAt),
            ], $rows),
        ));
    }
}
