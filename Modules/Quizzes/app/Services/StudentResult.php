<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Grades\Enums\ActivityMarkStatus;

/**
 * What all attempts of one student come to.
 */
final readonly class StudentResult
{
    public function __construct(
        /** Null while the attempt that counts is not marked, and for the average, where every attempt counts. */
        public ?int $countedAttemptId,
        /** In marks of the quiz, not yet in points of the gradebook. */
        public ?float $total,
        public ActivityMarkStatus $status,
    ) {}
}
