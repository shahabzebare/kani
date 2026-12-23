<?php

declare(strict_types=1);

namespace Modules\Grades\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Grades\Actions\RetryTotals;
use Modules\Grades\Actions\SaveGradebookSettings;
use Modules\Grades\Data\GradebookSettingsData;
use Modules\Grades\Services\DescribeGradebook;
use Modules\Grades\Services\GradebookVisits;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

final readonly class SetupController
{
    public function __construct(
        private GradebookVisits $visits,
        private CurrentUser $user,
    ) {}

    public function index(int $course, CourseHeader $header, DescribeGradebook $describe): Response
    {
        $access = $this->visits->courseFor(Ability::ViewGradebook, $course);
        $outline = $this->visits->outline($course);

        return Inertia::render('Grades::Setup', [
            'course' => $header->of($access),
            'gradebook' => $describe->describe($outline),
            'letters' => $describe->letters($outline),
            'canEdit' => $access->can(Ability::EditGradebook),
        ]);
    }

    public function update(int $course, GradebookSettingsData $form, SaveGradebookSettings $save): RedirectResponse
    {
        $this->visits->courseFor(Ability::EditGradebook, $course);
        $save->handle($course, $form, $this->user->id());
        Inertia::flash('toast', __('grades.saved'));

        return back();
    }

    public function retry(int $course, RetryTotals $retry): RedirectResponse
    {
        $this->visits->courseFor(Ability::EditGradebook, $course);
        $retry->handle($course);

        return back();
    }
}
