<?php

declare(strict_types=1);

namespace Modules\Quizzes\Enums;

/**
 * What a teacher does about a question that turned out to be wrong or unfair.
 */
enum Correction: string
{
    /** Marks old answers with the newest version of the question. */
    case Version = 'version';
    /** An answer counts when it is right in the student's version or in the newest one, so nobody loses. */
    case Either = 'either';
    case FullMarks = 'full_marks';
    /** Takes the question out of the total. */
    case NotCounted = 'not_counted';
    /** Takes earlier corrections back: every answer is marked with the version that its student saw. */
    case Original = 'original';

    public function usesNewVersion(): bool
    {
        return $this === self::Version || $this === self::Either;
    }
}
