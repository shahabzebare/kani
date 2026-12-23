<?php

declare(strict_types=1);

namespace Modules\Courses\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Courses\Actions\AddSection;
use Modules\Courses\Actions\DeleteSection;
use Modules\Courses\Actions\HighlightSection;
use Modules\Courses\Actions\MoveSection;
use Modules\Courses\Actions\PurgeSection;
use Modules\Courses\Actions\RestoreSection;
use Modules\Courses\Actions\SetSectionVisible;
use Modules\Courses\Actions\UpdateSection;
use Modules\Courses\Data\SectionFormData;
use Modules\Courses\Services\CourseVisits;
use Modules\Courses\Services\EditableContent;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

final readonly class SectionController
{
    public function __construct(
        private CurrentUser $user,
        private EditableContent $content,
    ) {}

    public function store(int $course, CourseVisits $visits, AddSection $addSection): RedirectResponse
    {
        $visits->openFor(Ability::EditCourseContent, $course, $this->user->id());
        $addSection->handle($course);

        return back();
    }

    public function update(int $section, SectionFormData $form, UpdateSection $updateSection): RedirectResponse
    {
        $updateSection->handle($this->content->section($section), $form);

        return back();
    }

    public function show(int $section, Request $request, SetSectionVisible $setVisible): RedirectResponse
    {
        $setVisible->handle($this->content->section($section), $request->boolean('visible'));

        return back();
    }

    public function highlight(int $section, Request $request, HighlightSection $highlight): RedirectResponse
    {
        $highlight->handle($this->content->section($section), $request->boolean('highlighted'));

        return back();
    }

    public function move(int $section, Request $request, MoveSection $moveSection): RedirectResponse
    {
        $moveSection->handle($this->content->section($section), $request->integer('position'));

        return back();
    }

    public function destroy(int $section, DeleteSection $deleteSection): RedirectResponse
    {
        $deleteSection->handle($this->content->section($section), $this->user->id());
        Inertia::flash('toast', __('courses.moved_to_bin'));

        return back();
    }

    public function restore(int $section, RestoreSection $restoreSection): RedirectResponse
    {
        $restoreSection->handle($this->content->section($section, deleted: true));
        Inertia::flash('toast', __('courses.restored'));

        return back();
    }

    public function purge(int $section, PurgeSection $purgeSection): RedirectResponse
    {
        $purgeSection->handle($this->content->section($section, deleted: true));
        Inertia::flash('toast', __('courses.deleted_plain'));

        return back();
    }
}
