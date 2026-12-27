<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Assignments\Data\ExtensionPersonData;
use Modules\Assignments\Data\ExtensionRowData;
use Modules\Assignments\Models\AssignmentExtension;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Contracts\CourseMembers;
use Modules\Courses\Data\PageLinksData;
use Modules\Courses\Enums\CourseRole;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UserSummaryData;
use Modules\Users\Enums\Ability;

/**
 * Who has more time for an assignment, and who can get it.
 */
final readonly class ExtensionsPage
{
    private const int PER_PAGE = 50;

    private const int PEOPLE_AT_ONCE = 20;

    public function __construct(
        private CampusClock $clock,
        private CourseGroups $groups,
        private CourseMembers $members,
        private DescribeAssignment $describe,
        private UserDirectory $users,
    ) {}

    /**
     * @param  list<int>  $chosenIds  students to start a new extension with
     * @return array<string, mixed>
     */
    public function props(OpenAssignment $open, int $page, array $chosenIds): array
    {
        $assignment = $open->assignment;
        $found = AssignmentExtension::query()->ofAssignment($assignment->id)->orderByRaw('group_id is null')->orderByDesc('id')->paginate(self::PER_PAGE, page: $page);

        return [
            'assignment' => $this->describe->assignment($open, null),
            'dueAtLocal' => $this->clock->write($assignment->due_at),
            'extensions' => $this->rows($open, array_values($found->items())),
            'pages' => new PageLinksData($page, self::PER_PAGE, $found->total()),
            'groups' => $this->groups->of($assignment->course_id),
            'chosen' => $chosenIds === [] ? [] : $this->people($open, array_values($this->users->findMany($chosenIds))),
        ];
    }

    /**
     * Students of the course to choose from while a name is typed.
     *
     * @return list<ExtensionPersonData>
     */
    public function search(OpenAssignment $open, string $text): array
    {
        $ids = $this->members->activeIds($open->course->courseId, CourseRole::Student);

        return $this->people($open, $this->users->page($ids, $text, 1, self::PEOPLE_AT_ONCE, namesOnly: ! $open->course->can(Ability::ViewMemberIdentity))->people);
    }

    /**
     * @param  list<UserSummaryData>  $people
     * @return list<ExtensionPersonData>
     */
    private function people(OpenAssignment $open, array $people): array
    {
        $identified = $open->course->can(Ability::ViewMemberIdentity);

        return array_map(fn (UserSummaryData $person): ExtensionPersonData => new ExtensionPersonData(
            $person->id,
            $person->name,
            $person->initials,
            $identified ? ($person->studentNumber ?? '') : '',
        ), $people);
    }

    /**
     * @param  list<AssignmentExtension>  $extensions
     * @return list<ExtensionRowData>
     */
    private function rows(OpenAssignment $open, array $extensions): array
    {
        $ids = fn (string $key): array => array_values(array_unique(array_filter(array_map(fn (AssignmentExtension $extension): mixed => $extension->getAttribute($key), $extensions), is_int(...))));
        $people = $this->users->findMany([...$ids('student_id'), ...$ids('updated_by')]);
        $groups = $this->groups->names($ids('group_id'));
        $identified = $open->course->can(Ability::ViewMemberIdentity);

        return array_map(function (AssignmentExtension $extension) use ($people, $groups, $identified): ExtensionRowData {
            $student = $people[$extension->student_id ?? 0] ?? null;

            return new ExtensionRowData(
                id: $extension->id,
                studentId: $extension->student_id,
                groupId: $extension->group_id,
                name: $student->name ?? $groups[$extension->group_id ?? 0] ?? '–',
                initials: $student?->initials,
                studentNumber: $identified ? $student?->studentNumber : null,
                dueAt: $extension->due_at,
                dueAtLocal: (string) $this->clock->write($extension->due_at),
                reason: $extension->reason,
                savedBy: $people[$extension->updated_by ?? 0]->name ?? null,
                savedAt: $extension->updated_at,
            );
        }, $extensions);
    }
}
