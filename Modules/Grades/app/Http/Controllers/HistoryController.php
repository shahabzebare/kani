<?php

declare(strict_types=1);

namespace Modules\Grades\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Grades\Data\HistoryFilterData;
use Modules\Grades\Data\ItemFactsData;
use Modules\Grades\Data\PartData;
use Modules\Grades\Services\DescribeGradebook;
use Modules\Grades\Services\GradebookVisits;
use Modules\Grades\Services\HistoryReader;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Enums\Ability;

final readonly class HistoryController
{
    public function __construct(private GradebookVisits $visits) {}

    public function __invoke(int $course, Request $request, HistoryFilterData $filter, HistoryReader $history, CourseHeader $header, DescribeGradebook $describe, UserDirectory $users): Response
    {
        $access = $this->visits->courseFor(Ability::ViewGradebook, $course);
        $from = $request->integer('from');
        $page = $history->page($course, $filter, $from === 0 ? null : $from);
        $student = $filter->student === null ? null : $users->findMany([$filter->student])[$filter->student] ?? null;

        return Inertia::render('Grades::History', [
            'course' => $header->of($access),
            'lines' => $page['lines'],
            'older' => $page['older'],
            'isFirst' => $from === 0,
            'filter' => $filter,
            // Chosen from the gradebook, by opening the history of a student.
            'student' => $student?->name,
            'columns' => array_values(array_map(
                fn (PartData $part): array => ['id' => $part->id, 'title' => $part->title],
                array_filter($describe->describe($this->visits->outline($course))->parts, fn (PartData $part): bool => $part->item instanceof ItemFactsData),
            )),
        ]);
    }
}
