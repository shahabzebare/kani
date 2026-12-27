<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

/**
 * The points of one student before and after a regrade.
 */
final readonly class StudentChange
{
    public function __construct(
        public int $userId,
        public ?float $old,
        public ?float $new,
        public bool $wasSeen,
        public bool $isKept,
    ) {}
}
