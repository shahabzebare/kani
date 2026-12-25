<?php

declare(strict_types=1);

namespace Modules\Grades\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\PageLinksData;
use Modules\Grades\Data\PeopleFilterData;
use Modules\Grades\Enums\Audience;
use Modules\Grades\Models\Gradebook;
use Modules\Grades\ReadModels\MyCourseGrades;
use Modules\Grades\Services\ClassAverages;
use Modules\Grades\Services\DescribeGradebook;
use Modules\Grades\Services\GradebookPeople;
use Modules\Grades\Services\GradebookSheet;
use Modules\Grades\Services\GradebookVisits;
use Modules\Grades\Services\GradeReport;
use Modules\Grades\Services\OutlineReader;
use Modules\Grades\Services\Roster;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Enums\Ability;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The tab "Grades" of a course: the gradebook for teachers, their own marks for students.
 */
final readonly class GradesController
{
    public const int PER_PAGE = 50;

    public function __construct(
        private GradebookVisits $visits,
        private CourseHeader $header,
        private CurrentUser $user,
        private OutlineReader $outlines,
        private CourseGroups $groups,
    ) {}

    public function index(Request $request, MyCourseGrades $grades): Response
    {
        $number = max(1, $request->integer('page', 1));
        $page = $grades->page($this->user->id(), $number);

        return Inertia::render('Grades::MyGrades', [
            'courses' => $page['courses'],
            'pages' => new PageLinksData($number, MyCourseGrades::PER_PAGE, $page['total']),
        ]);
    }

    public function show(int $course, PeopleFilterData $filter, GradebookPeople $people, DescribeGradebook $describe, ClassAverages $averages, GradeReport $report): Response
    {
        $access = $this->visits->course($course);

        if (! $access->can(Ability::ViewGradebook)) {
            return $this->own($access, $report);
        }

        $outline = $this->visits->outline($course);
        $choice = $this->groups->choose($access, $this->user->id(), $filter->group);
        $page = $people->page($outline, $access, $filter, $choice, self::PER_PAGE);

        return Inertia::render('Grades::Gradebook', [
            'course' => $this->header->of($access),
            'gradebook' => $describe->describe($outline),
            'rows' => $page['rows'],
            'pages' => new PageLinksData($filter->page, self::PER_PAGE, $page['total']),
            'filter' => ['search' => $filter->search, 'group' => $choice->picker->selected],
            'groups' => $choice->picker,
            'canEdit' => $access->can(Ability::EditGradebook),
            'canExport' => $access->can(Ability::ExportGradebook),
            // The page doesn't wait for this one.
            'averages' => Inertia::defer(fn (): array => $averages->of($course, $choice->userIds)),
        ]);
    }

    /**
     * What a student sees, as a teacher reads it.
     */
    public function student(int $course, int $user, GradeReport $report, Roster $roster, UserDirectory $users): Response
    {
        $access = $this->visits->courseFor(Ability::ViewGradebook, $course);
        abort_unless(in_array($user, $roster->everyone($course), true), 404);
        $person = $users->findMany([$user])[$user] ?? abort(404);

        return Inertia::render('Grades::Student', [
            'course' => $this->header->of($access),
            'student' => [
                'id' => $user,
                'name' => $person->name,
                'studentNumber' => $access->can(Ability::ViewMemberIdentity) ? $person->studentNumber : null,
            ],
            'report' => $report->of($this->visits->outline($course), $user, Audience::Staff),
            'canEdit' => $access->can(Ability::EditGradebook),
        ]);
    }

    public function export(int $course, PeopleFilterData $filter, GradebookSheet $sheet): BinaryFileResponse
    {
        $access = $this->visits->courseFor(Ability::ExportGradebook, $course);
        $within = $this->groups->limitTo($access, $this->user->id(), $filter->group);
        $path = $sheet->write($this->visits->outline($course), $access->can(Ability::ViewMemberIdentity), $within);
        $name = Str::ascii($access->code);

        return response()->download($path, 'grades-'.preg_replace('/[^A-Za-z0-9]+/', '-', $name).'-'.now(config()->string('kani.time_zone'))->toDateString().'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    private function own(CourseAccessData $access, GradeReport $report): Response
    {
        $access->authorize(Ability::ViewOwnGrades);
        // A visit by a student doesn't make a gradebook.
        $gradebook = Gradebook::query()->find($access->courseId);

        return Inertia::render('Grades::MyCourse', [
            'course' => $this->header->of($access),
            'report' => $gradebook instanceof Gradebook ? $report->of($this->outlines->read($gradebook), $this->user->id(), Audience::Student) : null,
        ]);
    }
}
