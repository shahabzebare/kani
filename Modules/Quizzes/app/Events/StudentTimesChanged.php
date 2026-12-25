<?php

declare(strict_types=1);

namespace Modules\Quizzes\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * These students have another time for a quiz, or more or fewer minutes, than before. Their times are not those of the
 * class, or no longer.
 */
final readonly class StudentTimesChanged implements ShouldDispatchAfterCommit
{
    /**
     * @param  list<int>  $userIds
     */
    public function __construct(
        public int $courseId,
        public int $quizId,
        public int $actorId,
        public ?CarbonImmutable $opensAt,
        public ?CarbonImmutable $closesAt,
        public array $userIds,
    ) {}
}
