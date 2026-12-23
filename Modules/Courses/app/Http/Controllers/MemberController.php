<?php

declare(strict_types=1);

namespace Modules\Courses\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Actions\AddMembers;
use Modules\Courses\Actions\ChangeMember;
use Modules\Courses\Actions\RemoveMember;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\AddMembersData;
use Modules\Courses\Data\MemberChangeData;
use Modules\Courses\Data\MemberFilterData;
use Modules\Courses\Data\PageLinksData;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\CourseMember;
use Modules\Courses\Services\CourseVisit;
use Modules\Courses\Services\CourseVisits;
use Modules\Courses\Services\MemberList;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UserSummaryData;
use Modules\Users\Enums\Ability;

final readonly class MemberController
{
    public function __construct(
        private CurrentUser $user,
        private CourseVisits $visits,
    ) {}

    public function index(int $course, MemberFilterData $filter, MemberList $list, CourseHeader $header): Response
    {
        $visit = $this->visits->openFor(Ability::ViewMembers, $course, $this->user->id());
        $managesTeachers = $this->managesTeachers($visit);
        $page = $list->page($visit, $filter, $managesTeachers);

        return Inertia::render('Courses::Members', [
            'course' => $header->of($visit->access),
            'members' => $page['rows'],
            'pages' => new PageLinksData($filter->page, MemberList::PER_PAGE, $page['total']),
            'filter' => ['search' => $filter->search, 'role' => $filter->role],
            'counts' => $list->counts($course),
            'showsIdentity' => $visit->access->can(Ability::ViewMemberIdentity),
            // The roles this person may give to others. Nobody else gets the "Add people" button.
            'roles' => $visit->access->can(Ability::ManageMembers) ? $this->rolesToGive($managesTeachers) : [],
        ]);
    }

    /**
     * People to choose from while a name is typed.
     */
    public function candidates(int $course, Request $request, UserDirectory $users): JsonResponse
    {
        $this->visits->openFor(Ability::ManageMembers, $course, $this->user->id());

        $found = $users->search(mb_substr($request->string('search')->trim()->value(), 0, 100));
        $present = CourseMember::query()->inCourse($course)->enrolled()
            ->whereIn('user_id', array_map(fn (UserSummaryData $user): int => $user->id, $found))
            ->userIds();

        return response()->json(array_map(fn (UserSummaryData $user): array => [
            'id' => $user->id,
            'name' => $user->name,
            'initials' => $user->initials,
            'detail' => $user->studentNumber ?? $user->username,
            'isMember' => in_array($user->id, $present, true),
        ], $found));
    }

    public function store(int $course, AddMembersData $form, AddMembers $addMembers): RedirectResponse
    {
        $visit = $this->visits->openFor(Ability::ManageMembers, $course, $this->user->id());
        $this->authorizeRole($visit, $form->role);

        $added = $addMembers->handle($course, $form->userIds, $form->role, $this->user->id());
        Inertia::flash('toast', __('courses.members.added', ['count' => (string) $added]));

        return back();
    }

    public function update(int $member, MemberChangeData $change, ChangeMember $changeMember): RedirectResponse
    {
        $found = $this->manageable($member, $change->role);
        $changeMember->handle($found, $change, $this->user->id());
        Inertia::flash('toast', __('courses.saved'));

        return back();
    }

    public function destroy(int $member, RemoveMember $removeMember): RedirectResponse
    {
        $removeMember->handle($this->manageable($member), $this->user->id());
        Inertia::flash('toast', __('courses.members.removed'));

        return back();
    }

    private function manageable(int $memberId, ?CourseRole $newRole = null): CourseMember
    {
        $member = CourseMember::query()->enrolled()->findOrFail($memberId);
        $visit = $this->visits->openFor(Ability::ManageMembers, $member->course_id, $this->user->id());
        $this->authorizeRole($visit, $member->role);
        $this->authorizeRole($visit, $newRole ?? $member->role);

        return $member;
    }

    private function authorizeRole(CourseVisit $visit, CourseRole $role): void
    {
        abort_unless($role->isManagedByTeachers() || $this->managesTeachers($visit), 403);
    }

    private function managesTeachers(CourseVisit $visit): bool
    {
        return $this->user->can(Ability::ManageMembers, $visit->access->orgUnitId);
    }

    /**
     * @return list<CourseRole>
     */
    private function rolesToGive(bool $managesTeachers): array
    {
        return array_values(array_filter(CourseRole::cases(), fn (CourseRole $role): bool => $managesTeachers || $role->isManagedByTeachers()));
    }
}
