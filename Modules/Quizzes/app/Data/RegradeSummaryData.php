<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Spatie\LaravelData\Data;

/**
 * What a regrade does to the class. Counts of students, unless it says otherwise.
 */
final class RegradeSummaryData extends Data
{
    public function __construct(
        /** With at least one marked attempt. */
        public readonly int $students,
        public readonly int $up,
        public readonly int $down,
        /** Points that appear or go away, because an answer no longer waits for a person, or waits again. */
        public readonly int $other,
        public readonly int $nowPass,
        public readonly int $nowFail,
        /** Whose points change after they could see them. */
        public readonly int $seen,
        public readonly int $seenDown,
        /** Whose mark in the gradebook stays, because of an override or a locked column. */
        public readonly int $kept,
        /** Answers with a mark from a person, which stays. */
        public readonly int $byHand,
        /** Attempts that are not marked yet. They follow the correction when they are. */
        public readonly int $running,
    ) {}
}
