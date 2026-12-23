<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Carbon\CarbonImmutable;
use Modules\Quizzes\Enums\SubmittedBy;
use Spatie\LaravelData\Data;

/**
 * The proof that an attempt was handed in.
 */
final class ReceiptData extends Data
{
    public function __construct(
        public readonly int $attemptId,
        public readonly string $code,
        public readonly CarbonImmutable $submittedAt,
        public readonly SubmittedBy $submittedBy,
        /** Answers that came after the deadline are kept for the teacher. */
        public readonly int $lateAnswers = 0,
    ) {}
}
