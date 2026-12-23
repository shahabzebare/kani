<?php

declare(strict_types=1);

namespace Modules\Quizzes\Exam;

use Modules\Quizzes\Enums\SubmittedBy;

/**
 * An attempt that takes no more answers, and what is left to store of it.
 */
final readonly class Closing
{
    public function __construct(
        /** The official time, in milliseconds. Never after the deadline. */
        public int $at,
        public SubmittedBy $by,
        public int $receivedAt,
        public Snapshot $rest,
        /** The student's last answers came too late and were not taken. */
        public bool $isLate,
    ) {}
}
