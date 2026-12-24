<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use BcMath\Number;
use Modules\Grades\Enums\Audience;
use Modules\Grades\Enums\PartStatus;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeItem;

/**
 * The rules of the gradebook, and nothing else: no queries and no rounding. The same input always gives the same totals.
 *
 * Every category gets two values. "Running" leaves empty columns out, so it says how a student does so far. "Final"
 * counts them as 0, so it says what the student would get if nothing more came in.
 *
 * Raise the gradebook's rules_version when a change here can move an existing total.
 */
final readonly class GradebookCalculator
{
    /**
     * @param  array<int, CountedMark>  $marks  keyed by column id
     * @return array<int, CategoryTotal> keyed by category id
     */
    public function totals(GradebookOutline $outline, array $marks, Audience $audience): array
    {
        $totals = [];
        $this->category($outline, $outline->root, $marks, $audience, $totals);

        return $totals;
    }

    /**
     * Whether the student sees everything that counts, so that both audiences get the same totals.
     *
     * @param  array<int, CountedMark>  $marks
     */
    public function isFullyVisible(GradebookOutline $outline, array $marks): bool
    {
        return count($outline->shown) === count($outline->items)
            && array_all($marks, fn (CountedMark $mark): bool => $mark->isReleased && ! $mark->isWithheld);
    }

    /**
     * @param  array<int, CountedMark>  $marks
     * @param  array<int, CategoryTotal>  $totals
     */
    private function category(GradebookOutline $outline, GradeCategory $category, array $marks, Audience $audience, array &$totals): CategoryTotal
    {
        $running = [];
        $final = [];
        $counted = 0;
        $total = 0;
        foreach ($outline->children[$category->id] ?? [] as $child) {
            if ($child instanceof GradeCategory) {
                $inside = $this->category($outline, $child, $marks, $audience, $totals);
                $counted += $inside->counted;
                $total += $inside->total;
                // A category without a single mark that counts has nothing to say, so it can't pull the total down.
                $status = $inside->final instanceof Number ? PartStatus::Used : PartStatus::Empty;
                $running[] = new TotalPart($child, $status, $inside->running);
                $final[] = new TotalPart($child, $status, $inside->final);

                continue;
            }

            $mark = $marks[$child->id] ?? null;
            $status = $this->status($outline, $child, $mark, $audience);
            $value = $status === PartStatus::Used ? $mark?->fraction : null;
            $counted += $status === PartStatus::Used ? 1 : 0;
            $total += in_array($status, [PartStatus::Used, PartStatus::Empty, PartStatus::Unreleased], true) ? 1 : 0;
            $running[] = new TotalPart($child, $status, $value);
            $final[] = new TotalPart($child, $status, $status === PartStatus::Empty ? new Number(0) : $value);
        }

        [$runningValue] = $this->combine($outline, $category, $running);
        [$finalValue, $parts] = $this->combine($outline, $category, $final);

        return $totals[$category->id] = new CategoryTotal($runningValue, $finalValue, $counted, $total, $parts);
    }

    private function status(GradebookOutline $outline, GradeItem $item, ?CountedMark $mark, Audience $audience): PartStatus
    {
        $isStudent = $audience === Audience::Student;

        return match (true) {
            isset($outline->uncounted[$item->id]) => PartStatus::NotCounted,
            $isStudent && (! isset($outline->shown[$item->id]) || $mark?->isWithheld === true) => PartStatus::Unreleased,
            $mark?->isExcluded === true => PartStatus::Excluded,
            // To the student, a mark that the activity hasn't shown yet is the same as no mark.
            ! $mark?->fraction instanceof Number || ($isStudent && ! $mark->isReleased) => PartStatus::Empty,
            default => PartStatus::Used,
        };
    }

    /**
     * @param  array<int, TotalPart>  $parts
     * @return array{Number|null, list<TotalPart>}
     */
    private function combine(GradebookOutline $outline, GradeCategory $category, array $parts): array
    {
        foreach ($this->lowest($outline, $category, $parts) as $index) {
            $parts[$index] = new TotalPart($parts[$index]->child, PartStatus::Dropped, null);
        }
        $sum = new Number(0);
        $weights = $sum;

        foreach ($parts as $index => $part) {
            if ($part->value instanceof Number) {
                $weight = $outline->weights[$category->id][$index];
                $sum = $sum->add($weight->mul($part->value));
                $weights = $part->child instanceof GradeItem && isset($outline->extra[$part->child->id]) ? $weights : $weights->add($weight);
            }
        }

        if ($weights <= 0) {
            return [null, array_values($parts)];
        }

        $value = Decimal::divide($sum, $weights);
        $limit = new Number($outline->gradebook->allow_over_max ? '1.5' : '1');

        return [$value > $limit ? $limit : $value, array_map(fn (TotalPart $part, int $index): TotalPart => $part->value instanceof Number
            ? new TotalPart($part->child, $part->status, $part->value, Decimal::divide($outline->weights[$category->id][$index], $weights))
            : $part, array_values($parts), array_keys($parts))];
    }

    /**
     * The parts that "drop the lowest" leaves out. One mark always stays, and of equal marks the first one goes.
     *
     * @param  array<int, TotalPart>  $parts
     * @return list<int>
     */
    private function lowest(GradebookOutline $outline, GradeCategory $category, array $parts): array
    {
        $drop = $outline->drops[$category->id] ?? 0;

        if ($drop === 0) {
            return [];
        }

        $values = array_filter(array_map(fn (TotalPart $part): ?Number => $part->value, $parts), fn (?Number $value): bool => $value instanceof Number);
        // Sorting keeps equal values in their order.
        uasort($values, fn (Number $first, Number $second): int => $first->compare($second));

        return array_slice(array_keys($values), 0, min($drop, max(0, count($values) - 1)));
    }
}
