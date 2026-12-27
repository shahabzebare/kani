<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Contracts\CourseMembers;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\PageLinksData;
use Modules\Courses\Enums\CourseRole;
use Modules\Quizzes\Data\ExtensionPersonData;
use Modules\Quizzes\Data\ExtensionRowData;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Models\QuizExtension;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UserSummaryData;
use Modules\Users\Enums\Ability;

/**
 * Who has another time for a quiz, and who can get one.
 */
final readonly class ExtensionsPage
{
    private const int PER_PAGE = 50;

    private const int PEOPLE_AT_ONCE = 20;

    public function __construct(
        private CampusClock $clock,
        private CourseGroups $groups,
        private CourseMembers $members,
        private UserDirectory $users,
    ) {}

    /**
     * @param  list<int>  $chosenIds  students to start a new extension with
     * @return array<string, mixed>
     */
    public function props(Quiz $quiz, CourseAccessData $course, int $page, array $chosenIds): array
    {
        $found = QuizExtension::query()->ofQuiz($quiz->id)->orderByRaw('group_id is null')->orderByDesc('id')->paginate(self::PER_PAGE, page: $page);

        return [
            'times' => [
                'opensAt' => $quiz->opens_at,
                'closesAt' => $quiz->closes_at,
                'timeLimit' => $quiz->time_limit_seconds === null ? null : intdiv($quiz->time_limit_seconds, 60),
            ],
            // Whether right answers wait for the last student.
            'holdsAnswers' => $quiz->review_preset->options(true)->attempt && $quiz->review_preset->waitsForClose(),
            'extensions' => $this->rows($course, array_values($found->items())),
            'pages' => new PageLinksData($page, self::PER_PAGE, $found->total()),
            'groups' => $this->groups->of($quiz->course_id),
            'chosen' => $chosenIds === [] ? [] : $this->people($course, array_values($this->users->findMany($chosenIds))),
        ];
    }

    /**
     * Students of the course to choose from while a name is typed.
     *
     * @return list<ExtensionPersonData>
     */
    public function search(CourseAccessData $course, string $text): array
    {
        $ids = $this->members->activeIds($course->courseId, CourseRole::Student);

        return $this->people($course, $this->users->page($ids, $text, 1, self::PEOPLE_AT_ONCE, namesOnly: ! $course->can(Ability::ViewMemberIdentity))->people);
    }

    /**
     * @param  list<UserSummaryData>  $people
     * @return list<ExtensionPersonData>
     */
    private function people(CourseAccessData $course, array $people): array
    {
        $identified = $course->can(Ability::ViewMemberIdentity);

        return array_map(fn (UserSummaryData $person): ExtensionPersonData => new ExtensionPersonData(
            $person->id,
            $person->name,
            $person->initials,
            $identified ? ($person->studentNumber ?? '') : '',
        ), $people);
    }

    /**
     * @param  list<QuizExtension>  $extensions
     * @return list<ExtensionRowData>
     */
    private function rows(CourseAccessData $course, array $extensions): array
    {
        $ids = fn (string $key): array => array_values(array_unique(array_filter(array_map(fn (QuizExtension $extension): mixed => $extension->getAttribute($key), $extensions), is_int(...))));
        $people = $this->users->findMany([...$ids('student_id'), ...$ids('updated_by')]);
        $groups = $this->groups->names($ids('group_id'));
        $identified = $course->can(Ability::ViewMemberIdentity);

        return array_map(function (QuizExtension $extension) use ($people, $groups, $identified): ExtensionRowData {
            $student = $people[$extension->student_id ?? 0] ?? null;

            return new ExtensionRowData(
                id: $extension->id,
                studentId: $extension->student_id,
                groupId: $extension->group_id,
                name: $student->name ?? $groups[$extension->group_id ?? 0] ?? '–',
                initials: $student?->initials,
                studentNumber: $identified ? $student?->studentNumber : null,
                opensAt: $extension->opens_at,
                closesAt: $extension->closes_at,
                opensAtLocal: $this->clock->write($extension->opens_at),
                closesAtLocal: $this->clock->write($extension->closes_at),
                extraMinutes: $extension->extra_minutes,
                reason: $extension->reason,
                savedBy: $people[$extension->updated_by ?? 0]->name ?? null,
                savedAt: $extension->updated_at,
            );
        }, $extensions);
    }
}
