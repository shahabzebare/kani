<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use BcMath\Number;
use Illuminate\Support\Facades\DB;
use Modules\Grades\Enums\Audience;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;

/**
 * Calculates and stores the totals of some students of a course.
 */
final readonly class StudentTotals
{
    /** Keeps memory flat in a course with thousands of students. */
    private const int AT_ONCE = 250;

    /**
     * A row from a newer version stays, so a slow calculation can't undo a faster one. A row that wouldn't change is
     * not written at all.
     */
    private const string SQL = <<<'SQL'
        INSERT INTO grade_results AS result (
            course_id, user_id, category_id, audience, running_fraction, final_fraction, running_points, final_points,
            official_percent, letter_band_id, is_pass, counted_items, total_items, rules_version, computed_version, breakdown
        )
        SELECT ?, user_id, category_id, audience, running, final, running * ?::numeric, final * ?::numeric,
            official, band_id, is_pass, counted, total, ?, ?, breakdown
        FROM jsonb_to_recordset(?::jsonb) AS row (
            user_id bigint, category_id bigint, audience text, running numeric(12, 8), final numeric(12, 8),
            official numeric(7, 4), band_id bigint, is_pass boolean, counted smallint, total smallint, breakdown jsonb
        )
        ORDER BY user_id, category_id, audience
        ON CONFLICT (course_id, user_id, category_id, audience) DO UPDATE SET
            running_fraction = excluded.running_fraction, final_fraction = excluded.final_fraction,
            running_points = excluded.running_points, final_points = excluded.final_points,
            official_percent = excluded.official_percent, letter_band_id = excluded.letter_band_id, is_pass = excluded.is_pass,
            counted_items = excluded.counted_items, total_items = excluded.total_items, rules_version = excluded.rules_version,
            computed_version = excluded.computed_version, computed_at = now(), breakdown = excluded.breakdown
        WHERE result.computed_version <= excluded.computed_version
            AND (result.running_fraction, result.final_fraction, result.running_points, result.final_points, result.official_percent,
                result.letter_band_id, result.is_pass, result.counted_items, result.total_items, result.breakdown)
            IS DISTINCT FROM (excluded.running_fraction, excluded.final_fraction, excluded.running_points, excluded.final_points, excluded.official_percent,
                excluded.letter_band_id, excluded.is_pass, excluded.counted_items, excluded.total_items, excluded.breakdown)
        SQL;

    public function __construct(
        private GradebookCalculator $calculator,
        private OfficialTotal $official,
        private EffectiveMark $effective,
    ) {}

    /**
     * @param  list<int>  $userIds
     */
    public function store(GradebookOutline $outline, array $userIds, int $version): void
    {
        $gradebook = $outline->gradebook;

        foreach (array_chunk($userIds, self::AT_ONCE) as $some) {
            $marks = $this->marks($outline, $some);
            $rows = [];

            foreach ($some as $userId) {
                $own = $marks[$userId] ?? [];
                $staff = $this->rows($outline, $userId, $own, Audience::Staff);
                $student = $this->calculator->isFullyVisible($outline, $own)
                    ? array_map(fn (array $row): array => [...$row, 'audience' => Audience::Student->value], $staff)
                    : $this->rows($outline, $userId, $own, Audience::Student);
                array_push($rows, ...$staff, ...$student);
            }

            DB::statement(self::SQL, [
                $gradebook->course_id, $gradebook->max_points, $gradebook->max_points,
                $gradebook->rules_version, $version, json_encode($rows, JSON_THROW_ON_ERROR),
            ]);
        }
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, array<int, CountedMark>> keyed by user id, then by column id
     */
    private function marks(GradebookOutline $outline, array $userIds): array
    {
        $marks = [];

        foreach (GradeEntry::query()->inColumns(array_keys($outline->items))->ofStudents($userIds)->get() as $entry) {
            $item = $outline->items[$entry->grade_item_id];
            $points = $this->effective->points($entry, $item->locked_at !== null);

            $marks[$entry->user_id][$item->id] = new CountedMark(
                fraction: $points === null ? null : Decimal::divide(Decimal::of($points), Decimal::of($item->max_points)),
                isExcluded: $entry->is_excluded,
                isWithheld: $entry->is_withheld,
                isReleased: $this->effective->isReleased($entry, $item),
            );
        }

        return $marks;
    }

    /**
     * @param  array<int, CountedMark>  $marks
     * @return list<array<string, mixed>>
     */
    private function rows(GradebookOutline $outline, int $userId, array $marks, Audience $audience): array
    {
        $rows = [];
        $totals = $this->calculator->totals($outline, $marks, $audience);
        $shares = [$outline->root->id => Decimal::of($outline->gradebook->max_points)];

        // Parents come first, so the share of a category is known when its own turn comes.
        foreach (array_reverse($totals, true) as $categoryId => $total) {
            $official = $categoryId === $outline->root->id && $total->final instanceof Number ? $this->official->percent($outline, $total->final) : null;

            $rows[] = [
                'user_id' => $userId,
                'category_id' => $categoryId,
                'audience' => $audience->value,
                'running' => $this->stored($total->running),
                'final' => $this->stored($total->final),
                'official' => $official instanceof Number ? (string) $official : null,
                'band_id' => $official instanceof Number ? $this->official->band($outline, $official)?->id : null,
                'is_pass' => $official instanceof Number ? $this->official->isPass($outline, $official) : null,
                'counted' => $total->counted,
                'total' => $total->total,
                'breakdown' => $this->breakdown($total, $shares),
            ];
        }

        return $rows;
    }

    /**
     * What each part could give and gave to the course total, in course points.
     *
     * @param  array<int, Number|null>  $shares  keyed by category id
     * @return list<array{type: string, id: int, status: string, share: string|null, points: string|null}>
     */
    private function breakdown(CategoryTotal $total, array &$shares): array
    {
        $lines = [];

        foreach ($total->parts as $part) {
            $around = $shares[$part->child instanceof GradeItem ? $part->child->category_id : (int) $part->child->parent_id] ?? null;
            $share = $around instanceof Number && $part->portion instanceof Number ? $around->mul($part->portion)->round(Decimal::SCALE) : null;

            if ($part->child instanceof GradeCategory) {
                $shares[$part->child->id] = $share;
            }

            $lines[] = [
                'type' => $part->child instanceof GradeItem ? 'item' : 'category',
                'id' => $part->child->id,
                'status' => $part->status->value,
                'share' => $share instanceof Number ? Decimal::text($share, 5) : null,
                'points' => $share instanceof Number && $part->value instanceof Number ? Decimal::text($share->mul($part->value), 5) : null,
            ];
        }

        return $lines;
    }

    private function stored(?Number $fraction): ?string
    {
        return $fraction instanceof Number ? Decimal::text($fraction, 8) : null;
    }
}
