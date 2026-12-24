<?php

declare(strict_types=1);

namespace Modules\Quizzes\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * A teacher changed when a quiz opens or closes, or how long it takes.
 */
final readonly class QuizRescheduled implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $courseId,
        public int $quizId,
        public int $actorId,
        public ?CarbonImmutable $opensAt,
        public ?CarbonImmutable $closesAt,
        /** When it would have opened before the change. */
        public ?CarbonImmutable $openedAt,
    ) {}
}
