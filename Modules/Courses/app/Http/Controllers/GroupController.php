<?php

declare(strict_types=1);

namespace Modules\Courses\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Actions\AddToGroup;
use Modules\Courses\Actions\DeleteGroup;
use Modules\Courses\Actions\MoveToGroup;
use Modules\Courses\Actions\RemoveFromGroup;
use Modules\Courses\Actions\SaveGroup;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\GroupFormData;
use Modules\Courses\Data\GroupMoveData;
use Modules\Courses\Data\GroupPeopleData;
use Modules\Courses\Models\CourseGroup;
use Modules\Courses\Services\CourseVisits;
use Modules\Courses\Services\GroupList;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

/**
 * The groups of a course. Who is in one is shown by the participants page, limited to the group.
 */
final readonly class GroupController
{
    public function __construct(
        private CurrentUser $user,
        private CourseVisits $visits,
    ) {}

    public function index(int $course, GroupList $list, CourseHeader $header): Response
    {
        $visit = $this->visits->openFor(Ability::ViewMembers, $course, $this->user->id());
        // Students only learn which groups they are in.
        $visit->access->authorize(Ability::ViewHiddenCourses);

        return Inertia::render('Courses::Groups', [
            'course' => $header->of($visit->access),
            'groups' => $list->rows($course),
            'withoutGroup' => $list->studentsWithoutGroup($course),
            'canManage' => $visit->access->can(Ability::ManageMembers),
        ]);
    }

    public function store(int $course, GroupFormData $form, SaveGroup $saveGroup): RedirectResponse
    {
        $this->visits->openFor(Ability::ManageMembers, $course, $this->user->id());
        $group = $saveGroup->handle($course, $form, $this->user->id());

        // The next step is to put people into it.
        return to_route('courses.members.index', ['course' => $course, 'group' => $group->id]);
    }

    public function update(int $group, GroupFormData $form, SaveGroup $saveGroup): RedirectResponse
    {
        $found = $this->manageable($group);
        $saveGroup->handle($found->course_id, $form, $this->user->id(), $found);

        return $this->done(__('courses.saved'));
    }

    public function destroy(int $group, DeleteGroup $deleteGroup): RedirectResponse
    {
        $deleteGroup->handle($this->manageable($group));

        return $this->done(__('courses.deleted_plain'));
    }

    public function add(int $group, GroupPeopleData $form, AddToGroup $addToGroup): RedirectResponse
    {
        $added = $addToGroup->handle($this->manageable($group), $form->memberIds, $this->user->id());

        return $this->done(__('courses.members.added', ['count' => (string) $added]));
    }

    public function move(int $group, int $member, GroupMoveData $form, MoveToGroup $moveToGroup): RedirectResponse
    {
        $from = $this->manageable($group);
        $to = CourseGroup::query()->inCourse($from->course_id)->findOrFail($form->groupId);
        $moveToGroup->handle($from, $to, $member, $this->user->id());

        return $this->done(__('courses.saved'));
    }

    public function remove(int $group, int $member, RemoveFromGroup $removeFromGroup): RedirectResponse
    {
        $removeFromGroup->handle($this->manageable($group), $member);

        return $this->done(__('courses.saved'));
    }

    private function manageable(int $groupId): CourseGroup
    {
        $group = CourseGroup::query()->findOrFail($groupId);
        $this->visits->openFor(Ability::ManageMembers, $group->course_id, $this->user->id());

        return $group;
    }

    private function done(string $toast): RedirectResponse
    {
        Inertia::flash('toast', $toast);

        return back();
    }
}
