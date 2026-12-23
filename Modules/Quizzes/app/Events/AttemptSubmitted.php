<?php

declare(strict_types=1);

namespace Modules\Quizzes\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * A student's attempt was handed in, by them or by the clock. Not sent for previews.
 */
final readonly class AttemptSubmitted implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $attemptId,
        public int $quizId,
        public int $userId,
        public CarbonImmutable $submittedAt,
        public string $receiptCode,
    ) {}
}
