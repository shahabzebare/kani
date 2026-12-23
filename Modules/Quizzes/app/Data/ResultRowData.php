<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Spatie\LaravelData\Data;

/**
 * A student and their attempts.
 */
final class ResultRowData extends Data
{
    /**
     * @param  list<AttemptRowData>  $attempts
     */
    public function __construct(
        public readonly int $userId,
        public readonly string $name,
        public readonly ?string $studentNumber,
        public readonly array $attempts,
    ) {}
}
