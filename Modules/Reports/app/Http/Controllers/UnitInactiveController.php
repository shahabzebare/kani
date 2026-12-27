<?php

declare(strict_types=1);

namespace Modules\Reports\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Data\PageLinksData;
use Modules\Reports\Data\InactiveStudentData;
use Modules\Reports\Data\ReportFileData;
use Modules\Reports\Data\UnitFilterData;
use Modules\Reports\Enums\ReportKind;
use Modules\Reports\ReadModels\CourseSets;
use Modules\Reports\ReadModels\InactiveStudents;
use Modules\Reports\Services\OneAtATime;
use Modules\Reports\Services\People;
use Modules\Reports\Services\Quiet;
use Modules\Reports\Services\ReportSheet;
use Modules\Reports\Services\UnitReports;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Data\Reach;
use Modules\Users\Enums\Ability;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Nothing here is kept between visits, because the list names people.
 */
final readonly class UnitInactiveController
{
    public const int PER_PAGE = 50;

    public function __construct(
        private UnitReports $reports,
        private InactiveStudents $inactive,
        private CourseSets $courses,
        private OneAtATime $oneAtATime,
        private Quiet $quiet,
        private People $people,
    ) {}

    public function show(UnitFilterData $filter, CurrentUser $user): Response
    {
        $page = $this->read($this->reports->scope(ReportKind::Inactive, $filter->unit), $filter, self::PER_PAGE, ($filter->page - 1) * self::PER_PAGE);
        $accounts = $user->reach(Ability::ViewUsers);
        $people = $this->people->named(array_map(fn (InactiveStudentData $row): int => $row->userId, $page['rows']), true);

        return Inertia::render('Reports::UnitInactive', [
            ...$this->reports->frame(ReportKind::Inactive, $filter),
            'days' => $filter->days,
            'rows' => array_map(fn (InactiveStudentData $row): array => [
                'person' => [
                    ...$people[$row->userId]->toArray(),
                    // A student of another department can take a course here. Their account belongs to that department.
                    'url' => $accounts->includes($row->homeUnitId) ? route('admin.users.show', $row->userId, false) : null,
                ],
                'lastActiveAt' => $row->lastActiveAt,
                'courses' => $row->courses,
            ], $page['rows']),
            'pages' => new PageLinksData($filter->page, self::PER_PAGE, $page['total']),
        ]);
    }

    public function export(UnitFilterData $filter, ReportSheet $sheet): BinaryFileResponse
    {
        $rows = $this->read($this->reports->scopeToExport(ReportKind::Inactive, $filter->unit), $filter)['rows'];
        $people = $this->people->named(array_map(fn (InactiveStudentData $row): int => $row->userId, $rows), true);

        return $sheet->download(new ReportFileData(
            name: "inactive-{$filter->days->value}d",
            title: __('reports.inactive.title'),
            about: $this->reports->place(ReportKind::Inactive, $filter->unit),
            meaning: __('reports.inactive.meaning', ['days' => $filter->days->value]),
            headings: [__('reports.number'), __('reports.student'), __('reports.inactive.last'), __('reports.inactive.courses')],
            rows: array_map(fn (InactiveStudentData $row): array => [
                $people[$row->userId]->studentNumber,
                $people[$row->userId]->name,
                $this->quiet->lastActive($row->lastActiveAt),
                $row->courses,
            ], $rows),
        ));
    }

    /**
     * @return array{rows: list<InactiveStudentData>, total: int}
     */
    private function read(Reach $scope, UnitFilterData $filter, ?int $limit = null, int $offset = 0): array
    {
        return $this->oneAtATime->run(fn (): array => $this->inactive->since($this->quiet->since($filter->days), $this->courses->running($scope), $limit, $offset));
    }
}
