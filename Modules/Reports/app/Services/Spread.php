<?php

declare(strict_types=1);

namespace Modules\Reports\Services;

use Modules\Grades\Data\ClassBandData;
use Modules\Grades\Data\ClassMarksData;
use Modules\Grades\Data\StudentMarkData;
use Modules\Reports\Data\BandCountData;
use Modules\Reports\Data\SpreadData;

/**
 * Describes the marks of a class in numbers.
 */
final readonly class Spread
{
    public function of(ClassMarksData $class): SpreadData
    {
        $percents = array_map(fn (StudentMarkData $mark): float => $mark->percent, $class->marks);
        sort($percents);
        $count = count($percents);
        $results = array_filter(array_map(fn (StudentMarkData $mark): ?bool => $mark->isPass, $class->marks), is_bool(...));

        return new SpreadData(
            students: $class->students,
            marked: $count,
            average: $count === 0 ? null : array_sum($percents) / $count,
            // The middle one, or halfway between the two in the middle.
            median: $count === 0 ? null : ($percents[intdiv($count - 1, 2)] + $percents[intdiv($count, 2)]) / 2,
            lowest: $percents[0] ?? null,
            highest: $percents[$count - 1] ?? null,
            passed: $results === [] ? null : count(array_filter($results)),
        );
    }

    /**
     * How many students have each letter, the highest first.
     *
     * @return list<BandCountData>
     */
    public function bands(ClassMarksData $class): array
    {
        $counts = array_count_values(array_filter(array_map(fn (StudentMarkData $mark): ?int => $mark->band, $class->marks), is_int(...)));

        return array_map(
            fn (ClassBandData $band, int $index): BandCountData => new BandCountData($band->label, $band->from, $counts[$index] ?? 0),
            $class->bands,
            array_keys($class->bands),
        );
    }

    /**
     * The students with one letter, or all with a mark. The lowest first, because they need help first.
     *
     * @return list<StudentMarkData>
     */
    public function students(ClassMarksData $class, ?int $band): array
    {
        $marks = array_values(array_filter($class->marks, fn (StudentMarkData $mark): bool => $band === null || $mark->band === $band));
        usort($marks, fn (StudentMarkData $first, StudentMarkData $second): int => [$first->percent, $first->userId] <=> [$second->percent, $second->userId]);

        return $marks;
    }
}
