<?php

declare(strict_types=1);

namespace Modules\Dashboard\Services;

use Carbon\CarbonImmutable;
use Modules\Courses\Contracts\OwnCourses;
use Modules\Courses\Data\DeadlineData;
use Modules\Courses\Data\OwnCourseData;
use Modules\Courses\Enums\DeadlineStatus;
use Modules\Dashboard\Data\AgendaRowData;
use Modules\Dashboard\Enums\DeadlineView;

/**
 * Every deadline of a person, sorted into the views of the page.
 */
final readonly class DeadlineList
{
    public const int PER_PAGE = 25;

    /** How long overdue work of a term that is over still asks for attention. */
    private const int DAYS_AFTER_TERM = 14;

    public function __construct(
        private OwnCourses $ownCourses,
        private Agenda $agenda,
    ) {}

    /**
     * The modules answer with all dates at once, because the counts need them. That stays small: a person has a few
     * hundred in the courses that are not archived.
     *
     * @return array{rows: list<AgendaRowData>, total: int, counts: array{overdue: int, week: int, month: int}}
     */
    public function page(int $userId, DeadlineView $view, int $page): array
    {
        $courses = array_column($this->ownCourses->of($userId), null, 'id');
        $views = ['overdue' => [], 'week' => [], 'month' => [], 'all' => [], 'past' => []];
        $now = CarbonImmutable::now();

        foreach ($this->agenda->of($userId, array_values($courses)) as $deadline) {
            foreach ($this->views($deadline, $courses[$deadline->courseId], $now) as $name) {
                $views[$name->value][] = $deadline;
            }
        }

        $found = $view === DeadlineView::Past ? array_reverse($views['past']) : $views[$view->value];

        return [
            'rows' => array_map(
                fn (DeadlineData $deadline): AgendaRowData => AgendaRowData::of($deadline, $courses[$deadline->courseId]),
                array_slice($found, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            ),
            'total' => count($found),
            'counts' => ['overdue' => count($views['overdue']), 'week' => count($views['week']), 'month' => count($views['month'])],
        ];
    }

    /**
     * @return list<DeadlineView>
     */
    private function views(DeadlineData $deadline, OwnCourseData $course, CarbonImmutable $now): array
    {
        $isLeftBehind = $course->hasEnded && $deadline->at < $now->subDays(self::DAYS_AFTER_TERM);

        return match (true) {
            $deadline->status === DeadlineStatus::Overdue && ! $isLeftBehind => [DeadlineView::Overdue, DeadlineView::All],
            $deadline->at < $now => [DeadlineView::Past],
            $deadline->at <= $now->addDays(7) => [DeadlineView::Week, DeadlineView::Month, DeadlineView::All],
            $deadline->at <= $now->addDays(30) => [DeadlineView::Month, DeadlineView::All],
            default => [DeadlineView::All],
        };
    }
}
