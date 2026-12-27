<?php

declare(strict_types=1);

namespace Modules\Reports\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Contracts\CourseMembers;
use Modules\Courses\Data\PageLinksData;
use Modules\Courses\Enums\CourseRole;
use Modules\Reports\Data\ActivityOptionData;
use Modules\Reports\Data\MissingFilterData;
use Modules\Reports\Data\MissingItemData;
use Modules\Reports\Data\MissingStudentData;
use Modules\Reports\Data\ReportFileData;
use Modules\Reports\Enums\MissingState;
use Modules\Reports\Enums\ReportKind;
use Modules\Reports\ReadModels\MissingWork;
use Modules\Reports\Services\CourseReports;
use Modules\Reports\Services\People;
use Modules\Reports\Services\ReportSheet;
use Modules\Users\Enums\Ability;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final readonly class CourseMissingController
{
    public const int PER_PAGE = 50;

    public function __construct(
        private CourseReports $reports,
        private MissingWork $work,
        private People $people,
    ) {}

    public function show(int $course, MissingFilterData $filter, CourseMembers $members): Response
    {
        $access = $this->reports->open($course, ReportKind::Missing);
        $activities = $this->work->activities($course);
        $chosen = $this->chosen($activities, $filter->item);
        $page = $this->work->students($course, $chosen?->id, self::PER_PAGE, ($filter->page - 1) * self::PER_PAGE);
        $people = $this->people->named(
            array_map(fn (MissingStudentData $row): int => $row->userId, $page['rows']),
            $access->can(Ability::ViewMemberIdentity),
            $access->can(Ability::ViewGradebook) ? fn (int $id): string => route('grades.student', [$course, $id], false) : null,
        );

        return Inertia::render('Reports::CourseMissing', [
            ...$this->reports->frame($access, ReportKind::Missing),
            'activities' => $activities,
            'item' => $chosen?->id,
            'students' => count($members->activeIds($course, CourseRole::Student)),
            'rows' => array_map(fn (MissingStudentData $row): array => ['person' => $people[$row->userId], 'items' => $row->items], $page['rows']),
            'pages' => new PageLinksData($filter->page, self::PER_PAGE, $page['total']),
            // Where the teacher sees and grades everybody's work.
            'workUrl' => match ($chosen?->type) {
                'assignment' => route('assignments.submissions.index', ['item' => $chosen->id, 'filter' => 'not_submitted'], false),
                'quiz' => route('quizzes.results', $chosen->id, false),
                default => null,
            },
        ]);
    }

    public function export(int $course, MissingFilterData $filter, ReportSheet $sheet): BinaryFileResponse
    {
        $access = $this->reports->openToExport($course, ReportKind::Missing);
        $chosen = $this->chosen($this->work->activities($course), $filter->item);
        $rows = $this->work->students($course, $chosen?->id)['rows'];
        $people = $this->people->named(array_map(fn (MissingStudentData $row): int => $row->userId, $rows), true);

        return $sheet->download(new ReportFileData(
            name: "not-handed-in-{$access->code}",
            title: __('reports.missing.title'),
            about: implode(' · ', array_filter([$access->code, $access->title, $chosen?->title])),
            meaning: __($chosen instanceof ActivityOptionData ? 'reports.missing.meaning_one' : 'reports.missing.meaning'),
            headings: [__('reports.number'), __('reports.student'), __('reports.missing.count'), __('reports.missing.work')],
            rows: array_map(fn (MissingStudentData $row): array => [
                $people[$row->userId]->studentNumber,
                $people[$row->userId]->name,
                count($row->items),
                implode(', ', array_map(fn (MissingItemData $item): string => $item->state === MissingState::Nothing ? $item->title : "{$item->title} (".__("reports.missing.state.{$item->state->value}").')', $row->items)),
            ], $rows),
        ));
    }

    /**
     * @param  list<ActivityOptionData>  $activities
     */
    private function chosen(array $activities, ?int $itemId): ?ActivityOptionData
    {
        return $itemId === null ? null : array_find($activities, fn (ActivityOptionData $activity): bool => $activity->id === $itemId) ?? abort(404);
    }
}
