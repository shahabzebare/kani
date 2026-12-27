<?php

declare(strict_types=1);

namespace Modules\Grades\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\PageLinksData;
use Modules\Grades\Actions\ChangeEntry;
use Modules\Grades\Actions\SaveMarks;
use Modules\Grades\Data\EntryChangeData;
use Modules\Grades\Data\PeopleFilterData;
use Modules\Grades\Data\TypedMarkData;
use Modules\Grades\Data\TypedMarksData;
use Modules\Grades\Services\DescribeEntry;
use Modules\Grades\Services\DescribeGradebook;
use Modules\Grades\Services\GradebookPeople;
use Modules\Grades\Services\GradebookVisits;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

/**
 * Marks of one column. The page saves them in the background, so these answer with JSON.
 */
final readonly class MarkController
{
    public function __construct(
        private GradebookVisits $visits,
        private GradebookPeople $people,
        private CurrentUser $user,
    ) {}

    /**
     * One column with every student, which is how phones show the gradebook.
     */
    public function index(int $course, int $column, PeopleFilterData $filter, CourseGroups $groups, CourseHeader $header, DescribeGradebook $describe): Response
    {
        $access = $this->visits->courseFor(Ability::ViewGradebook, $course);
        $outline = $this->visits->outline($course);
        abort_unless(isset($outline->items[$column]), 404);
        $choice = $groups->choose($access, $this->user->id(), $filter->group);
        $page = $this->people->page($outline, $access, $filter, $choice, GradesController::PER_PAGE);

        return Inertia::render('Grades::Column', [
            'course' => $header->of($access),
            'gradebook' => $describe->describe($outline),
            'columnId' => $column,
            'rows' => $page['rows'],
            'pages' => new PageLinksData($filter->page, GradesController::PER_PAGE, $page['total']),
            'filter' => ['search' => $filter->search, 'group' => $choice->picker->selected],
            'groups' => $choice->picker,
            'canEdit' => $access->can(Ability::EditGradebook),
        ]);
    }

    public function store(int $course, int $column, TypedMarksData $form, SaveMarks $saveMarks): JsonResponse
    {
        $access = $this->visits->courseFor(Ability::EditGradebook, $course);
        $result = $saveMarks->handle($this->visits->column($course, $column), $form->marks, $this->user->id());

        return response()->json([
            'rows' => $this->people->some($this->visits->outline($course), $access, array_map(fn (TypedMarkData $mark): int => $mark->userId, $form->marks)),
            // An object even when it is empty.
            'errors' => (object) $result->errors,
            'conflicts' => $result->conflicts,
        ]);
    }

    public function show(int $course, int $column, int $user, DescribeEntry $describe): JsonResponse
    {
        $this->visits->courseFor(Ability::ViewGradebook, $course);

        return response()->json($describe->describe($this->visits->column($course, $column), $user));
    }

    public function update(int $course, int $column, int $user, EntryChangeData $change, ChangeEntry $changeEntry): JsonResponse
    {
        $access = $this->visits->courseFor(Ability::EditGradebook, $course);
        $changeEntry->handle($this->visits->column($course, $column), $user, $change, $this->user->id());

        return response()->json(['rows' => $this->people->some($this->visits->outline($course), $access, [$user])]);
    }
}
