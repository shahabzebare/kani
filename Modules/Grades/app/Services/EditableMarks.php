<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Illuminate\Validation\ValidationException;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;

/**
 * What every change of a mark checks first.
 */
final readonly class EditableMarks
{
    public function __construct(
        private Roster $roster,
        private WesternNumber $numbers,
    ) {}

    /**
     * The column, held until the end of the transaction so that nobody locks or rescales it in the meantime.
     */
    public function hold(GradeItem $item): GradeItem
    {
        return GradeItem::query()->notDeleted()->lock('for no key update')->findOrFail($item->id);
    }

    /**
     * @throws ValidationException
     */
    public function refuseLocked(GradeItem $item, string $field = 'marks'): void
    {
        if ($item->locked_at !== null) {
            throw ValidationException::withMessages([$field => __('grades.error.column_locked')]);
        }
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, GradeEntry> keyed by student, held until the end of the transaction
     */
    public function entries(GradeItem $item, array $userIds): array
    {
        $entries = [];

        foreach (GradeEntry::query()->inColumns([$item->id])->ofStudents($userIds)->orderBy('user_id')->lockForUpdate()->get() as $entry) {
            $entries[$entry->user_id] = $entry;
        }

        return $entries;
    }

    /**
     * @return array<int, true> keyed by student
     */
    public function students(int $courseId): array
    {
        return array_fill_keys($this->roster->activeIds($courseId), true);
    }

    /**
     * Turns what a teacher typed into points. A wrong mark is refused and never cut to the maximum.
     *
     * @return numeric-string
     *
     * @throws InvalidMark
     */
    public function points(string $typed, GradeItem $item): string
    {
        $points = $this->numbers->mark($typed) ?? throw new InvalidMark(__('grades.error.not_a_mark'));

        return Decimal::of($points) > Decimal::of($item->max_points)
            ? throw new InvalidMark(__('grades.error.above_max', ['max' => Decimal::short($item->max_points)]))
            : Decimal::text(Decimal::of($points), 3);
    }
}
