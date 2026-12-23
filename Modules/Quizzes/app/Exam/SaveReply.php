<?php

declare(strict_types=1);

namespace Modules\Quizzes\Exam;

use Modules\Quizzes\Enums\SaveStatus;

/**
 * What Redis says about a save. Times are in milliseconds.
 */
final readonly class SaveReply
{
    public function __construct(
        public SaveStatus $status,
        /** The last save that is stored. */
        public int $seq = 0,
        public int $now = 0,
        /** 0 without one. */
        public int $deadline = 0,
        public int $page = 0,
    ) {}
}
