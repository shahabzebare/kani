<?php

declare(strict_types=1);

namespace Modules\Dashboard\Services;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Communication\Contracts\LatestAnnouncements;
use Modules\Communication\Data\AnnouncementData;
use Modules\Core\Contracts\ShowsHome;
use Modules\Courses\Contracts\OwnCourses;
use Modules\Courses\Data\DeadlineData;
use Modules\Courses\Data\OwnCourseData;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\DeadlineStatus;
use Modules\Dashboard\Data\AgendaRowData;
use Modules\Dashboard\Data\HomeCourseData;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

/**
 * What needs a person's attention. What it shows depends on their courses and rights, not on one role, so someone who
 * teaches one course and studies in another sees both. Nothing here is cached: it is small, and it is personal.
 */
final readonly class HomePage implements ShowsHome
{
    private const int DAYS_BACK = 14;

    private const int DAYS_AHEAD = 30;

    private const int TEACHING_DAYS_AHEAD = 14;

    private const int DEADLINES = 6;

    private const int COURSES = 12;

    private const int TO_GRADE = 8;

    private const int ANNOUNCEMENTS = 3;

    /** Pinned ones come first, so an urgent one can be further down. */
    private const int ANNOUNCEMENTS_CHECKED = 10;

    public function __construct(
        private CurrentUser $me,
        private OwnCourses $ownCourses,
        private Agenda $agenda,
        private ToGrade $toGrade,
        private LatestAnnouncements $announcements,
        private Attention $attention,
    ) {}

    public function show(Request $request): Response
    {
        $now = CarbonImmutable::now();
        $courses = $this->ownCourses->of($this->me->id());
        $running = array_values(array_filter($courses, fn (OwnCourseData $course): bool => ! $course->hasEnded));
        $byId = array_column($courses, null, 'id');

        $deadlines = $this->agenda->of($this->me->id(), $courses, $now->subDays(self::DAYS_BACK), $now->addDays(self::DAYS_AHEAD));
        $toDo = array_values(array_filter($deadlines, fn (DeadlineData $deadline): bool => $deadline->status?->needsStudent() === true));
        // Overdue work first. The sort keeps the order of dates.
        usort($toDo, fn (DeadlineData $a, DeadlineData $b): int => ($b->status === DeadlineStatus::Overdue) <=> ($a->status === DeadlineStatus::Overdue));
        $expected = array_values(array_filter($deadlines, fn (DeadlineData $deadline): bool => ! $deadline->status instanceof DeadlineStatus
            && $deadline->at->betweenIncluded($now, $now->addDays(self::TEACHING_DAYS_AHEAD))));

        $toGrade = $this->toGrade->of($courses);
        $announcements = $this->announcements->latest($this->me->id(), self::ANNOUNCEMENTS_CHECKED);
        $row = fn (DeadlineData $deadline): AgendaRowData => AgendaRowData::of($deadline, $byId[$deadline->courseId]);

        return Inertia::render('Dashboard::Home', [
            'now' => $now->toIso8601String(),
            'term' => $this->term($running),
            'courses' => $this->courses($running, $toDo),
            'courseCount' => count($courses),
            'isStudent' => array_any($courses, fn (OwnCourseData $course): bool => $course->role === CourseRole::Student),
            'isTeacher' => array_any($courses, fn (OwnCourseData $course): bool => $course->role->allows(Ability::ViewSubmissions)),
            'toDo' => array_map($row, array_slice($toDo, 0, self::DEADLINES)),
            'expected' => array_map($row, array_slice($expected, 0, self::DEADLINES)),
            'toGrade' => array_slice($toGrade, 0, self::TO_GRADE),
            'toGradeCount' => array_sum(array_column($toGrade, 'count')),
            'urgent' => array_find($announcements, fn (AnnouncementData $announcement): bool => $announcement->isUrgent && ! $announcement->isRead),
            'announcements' => array_slice($announcements, 0, self::ANNOUNCEMENTS),
            'attention' => $this->attention->all(),
        ]);
    }

    /**
     * @param  list<OwnCourseData>  $running
     * @return array{name: string, week: int|null}|null
     */
    private function term(array $running): ?array
    {
        $course = array_find($running, fn (OwnCourseData $course): bool => $course->term !== null);

        return $course?->term === null ? null : ['name' => $course->term, 'week' => $course->termWeek];
    }

    /**
     * The course with the most pressing work first, then the one opened last.
     *
     * @param  list<OwnCourseData>  $running
     * @param  list<DeadlineData>  $toDo
     * @return list<HomeCourseData>
     */
    private function courses(array $running, array $toDo): array
    {
        $next = [];

        foreach ($toDo as $place => $deadline) {
            $next[$deadline->courseId] ??= $place;
        }

        usort($running, fn (OwnCourseData $a, OwnCourseData $b): int => ($next[$a->id] ?? PHP_INT_MAX) <=> ($next[$b->id] ?? PHP_INT_MAX));

        return array_map(fn (OwnCourseData $course): HomeCourseData => new HomeCourseData(
            id: $course->id,
            code: $course->code,
            title: $course->title,
            url: $course->url,
            teachers: $course->teachers,
            isVisible: $course->isVisible,
            next: isset($next[$course->id]) ? AgendaRowData::of($toDo[$next[$course->id]], $course) : null,
        ), array_slice($running, 0, self::COURSES));
    }
}
