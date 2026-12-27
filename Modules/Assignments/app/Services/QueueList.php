<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Assignments\Data\QueueFilterData;
use Modules\Assignments\Data\QueueRowData;
use Modules\Assignments\Enums\QueueSort;
use Modules\Assignments\Models\AssignmentParticipantState;
use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Assignments\ReadModels\GradingQueue;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UserSummaryData;
use Modules\Users\Enums\Ability;

/**
 * The students of the grading queue, by page and in order.
 */
final readonly class QueueList
{
    public const int PER_PAGE = 50;

    public function __construct(
        private CourseGroups $groups,
        private CurrentUser $user,
        private GradingQueue $queue,
        private GradingState $state,
        private SubmissionWindow $window,
        private StudentDates $dates,
        private UserDirectory $users,
    ) {}

    /**
     * @param  list<int>|null  $within  the people of the chosen group, or null for everyone
     * @return array{rows: list<QueueRowData>, total: int}
     */
    public function page(OpenAssignment $open, bool $hasPoints, QueueFilterData $filter, ?array $within): array
    {
        $ids = $this->queue->studentIds($open->assignment, $hasPoints, $filter->filter, $filter->sort, $within);

        if ($filter->sort === QueueSort::Name) {
            $page = $this->users->page($ids, $filter->search ?? '', $filter->page, self::PER_PAGE, namesOnly: ! $open->course->can(Ability::ViewMemberIdentity));

            return ['rows' => $this->rows($open, $hasPoints, $filter, $page->people), 'total' => $page->total];
        }

        $found = $this->search($open, $ids, $filter);
        $shown = array_slice($found, ($filter->page - 1) * self::PER_PAGE, self::PER_PAGE);

        return ['rows' => $this->rows($open, $hasPoints, $filter, $this->inOrder($shown)), 'total' => count($found)];
    }

    /**
     * Where a student is in the list. Someone who isn't in it, such as after a search, is before the first.
     *
     * @return array{position: int|null, total: int, previous: int|null, next: int|null}
     */
    public function around(OpenAssignment $open, bool $hasPoints, QueueFilterData $filter, int $studentId): array
    {
        $ids = $this->order($open, $hasPoints, $filter);
        $index = array_search($studentId, $ids, true);

        return [
            'position' => $index === false ? null : $index + 1,
            'total' => count($ids),
            'previous' => $index === false ? null : ($ids[$index - 1] ?? null),
            'next' => $ids[$index === false ? 0 : $index + 1] ?? null,
        ];
    }

    /**
     * Everyone in the list, in the order of the list.
     *
     * @return list<int> student ids
     */
    private function order(OpenAssignment $open, bool $hasPoints, QueueFilterData $filter): array
    {
        // Two queries, only for those who came from the list of one group.
        $within = $filter->group === null ? null : $this->groups->choose($open->course, $this->user->id(), $filter->group)->userIds;
        $ids = $this->queue->studentIds($open->assignment, $hasPoints, $filter->filter, $filter->sort, $within);

        return $filter->sort === QueueSort::Name ? $this->inNameOrder($open, $ids, $filter) : $this->search($open, $ids, $filter);
    }

    /**
     * Leaves out who the search doesn't match, and keeps the order.
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    private function search(OpenAssignment $open, array $ids, QueueFilterData $filter): array
    {
        return $filter->search === null ? $ids : array_values(array_intersect($ids, $this->inNameOrder($open, $ids, $filter)));
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    private function inNameOrder(OpenAssignment $open, array $ids, QueueFilterData $filter): array
    {
        $everyone = $this->users->page($ids, $filter->search ?? '', 1, max(1, count($ids)), namesOnly: ! $open->course->can(Ability::ViewMemberIdentity));

        return array_map(fn (UserSummaryData $person): int => $person->id, $everyone->people);
    }

    /**
     * @param  list<int>  $ids
     * @return list<UserSummaryData>
     */
    private function inOrder(array $ids): array
    {
        $people = $this->users->findMany($ids);

        return array_values(array_filter(array_map(fn (int $id): ?UserSummaryData => $people[$id] ?? null, $ids)));
    }

    /**
     * @param  list<UserSummaryData>  $people
     * @return list<QueueRowData>
     */
    private function rows(OpenAssignment $open, bool $hasPoints, QueueFilterData $filter, array $people): array
    {
        $assignment = $open->assignment;
        $ids = array_map(fn (UserSummaryData $person): int => $person->id, $people);
        $submissions = AssignmentSubmission::query()->latestOf($assignment->id, $ids)->with('grade')->withCount('files')->get()->keyBy('student_id');
        $locked = AssignmentParticipantState::query()->lockedAmong($assignment->id, $ids);
        $dates = $this->dates->ofMany($assignment, $ids);
        $identified = $open->course->can(Ability::ViewMemberIdentity);

        return array_map(function (UserSummaryData $person) use ($assignment, $dates, $hasPoints, $filter, $submissions, $locked, $identified): QueueRowData {
            $submission = $submissions->get($person->id);
            $grade = $submission?->grade;
            $isSubmitted = $submission?->isSubmitted() === true;

            return new QueueRowData(
                studentId: $person->id,
                name: $person->name,
                initials: $person->initials,
                studentNumber: $identified ? $person->studentNumber : null,
                status: $this->state->of($assignment, $submission, $hasPoints),
                submittedAt: $isSubmitted ? $submission->submitted_at : null,
                lateBySeconds: $isSubmitted ? $this->window->lateBy($dates[$person->id], $submission->submitted_at) : 0,
                extendedUntil: $dates[$person->id] === $assignment ? null : $dates[$person->id]->due_at,
                isResubmitted: $isSubmitted && $grade?->graded_at !== null && $submission->submitted_at > $grade->graded_at,
                fileCount: $submission->files_count ?? 0,
                points: $grade?->points,
                finalPoints: $grade?->final_points,
                gradeVersion: $grade->version ?? 0,
                isReleased: $grade?->released_at !== null,
                isLocked: in_array($person->id, $locked, true),
                url: route('assignments.submissions.show', [$assignment->id, $person->id, ...$filter->toQuery()], false),
            );
        }, $people);
    }
}
