<?php

declare(strict_types=1);

namespace Modules\Grades\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Grades\Actions\DeleteColumn;
use Modules\Grades\Actions\MovePart;
use Modules\Grades\Actions\SaveColumn;
use Modules\Grades\Actions\SetLock;
use Modules\Grades\Actions\SetRelease;
use Modules\Grades\Data\ColumnFormData;
use Modules\Grades\Data\LockFormData;
use Modules\Grades\Data\ReleaseFormData;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Services\GradebookVisits;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

final readonly class ColumnController
{
    public function __construct(
        private GradebookVisits $visits,
        private CurrentUser $user,
    ) {}

    public function store(int $course, ColumnFormData $form, SaveColumn $save): RedirectResponse
    {
        $this->visits->courseFor(Ability::EditGradebook, $course);
        $save->handle($course, null, $form, $this->user->id());
        Inertia::flash('toast', __('grades.saved'));

        return back();
    }

    public function update(int $course, int $column, ColumnFormData $form, SaveColumn $save): RedirectResponse
    {
        $save->handle($course, $this->editable($course, $column), $form, $this->user->id());
        Inertia::flash('toast', __('grades.saved'));

        return back();
    }

    public function destroy(int $course, int $column, DeleteColumn $delete): RedirectResponse
    {
        $delete->handle($this->editable($course, $column), $this->user->id());
        Inertia::flash('toast', __('grades.deleted'));

        return back();
    }

    public function move(int $course, int $column, Request $request, MovePart $move): RedirectResponse
    {
        $move->handle($this->editable($course, $column), $request->boolean('up'));

        return back();
    }

    public function release(int $course, int $column, ReleaseFormData $form, SetRelease $release): RedirectResponse
    {
        $release->handle($this->editable($course, $column), $form, $this->user->id());
        Inertia::flash('toast', __("grades.release.done.{$form->state->value}"));

        return back();
    }

    public function lock(int $course, int $column, LockFormData $form, SetLock $lock): RedirectResponse
    {
        $lock->handle($this->editable($course, $column), $form->isLocked, $form->reason, $this->user->id());
        Inertia::flash('toast', $form->isLocked ? __('grades.lock.locked') : __('grades.lock.unlocked'));

        return back();
    }

    private function editable(int $courseId, int $columnId): GradeItem
    {
        $this->visits->courseFor(Ability::EditGradebook, $courseId);

        return $this->visits->column($courseId, $columnId);
    }
}
