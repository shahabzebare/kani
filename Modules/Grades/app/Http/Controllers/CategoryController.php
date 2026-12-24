<?php

declare(strict_types=1);

namespace Modules\Grades\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Grades\Actions\DeleteCategory;
use Modules\Grades\Actions\MovePart;
use Modules\Grades\Actions\SaveCategory;
use Modules\Grades\Actions\SaveWeights;
use Modules\Grades\Actions\SetRelease;
use Modules\Grades\Data\CategoryFormData;
use Modules\Grades\Data\ReleaseFormData;
use Modules\Grades\Data\WeightsData;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Services\GradebookVisits;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

final readonly class CategoryController
{
    public function __construct(
        private GradebookVisits $visits,
        private CurrentUser $user,
    ) {}

    public function store(int $course, CategoryFormData $form, SaveCategory $save): RedirectResponse
    {
        $this->visits->courseFor(Ability::EditGradebook, $course);
        $save->handle($course, null, $form, $this->user->id());
        Inertia::flash('toast', __('grades.saved'));

        return back();
    }

    public function update(int $course, int $category, CategoryFormData $form, SaveCategory $save): RedirectResponse
    {
        $save->handle($course, $this->editable($course, $category), $form, $this->user->id());
        Inertia::flash('toast', __('grades.saved'));

        return back();
    }

    public function destroy(int $course, int $category, DeleteCategory $delete): RedirectResponse
    {
        $delete->handle($this->editable($course, $category), $this->user->id());
        Inertia::flash('toast', __('grades.deleted'));

        return back();
    }

    public function move(int $course, int $category, Request $request, MovePart $move): RedirectResponse
    {
        $move->handle($this->editable($course, $category), $request->boolean('up'));

        return back();
    }

    public function weights(int $course, int $category, WeightsData $form, SaveWeights $save): RedirectResponse
    {
        $save->handle($this->editable($course, $category), $form->weights, $this->user->id());
        Inertia::flash('toast', __('grades.saved'));

        return back();
    }

    public function release(int $course, int $category, ReleaseFormData $form, SetRelease $release): RedirectResponse
    {
        $release->handle($this->editable($course, $category), $form, $this->user->id());
        Inertia::flash('toast', __("grades.release.done.{$form->state->value}"));

        return back();
    }

    private function editable(int $courseId, int $categoryId): GradeCategory
    {
        $this->visits->courseFor(Ability::EditGradebook, $courseId);

        return $this->visits->category($courseId, $categoryId);
    }
}
