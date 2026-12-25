<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Spatie\LaravelData\Data;

/**
 * A student whose points change.
 */
final class RegradeResultData extends Data
{
    public function __construct(
        public readonly int $userId,
        public readonly string $name,
        public readonly ?string $studentNumber,
        public readonly ?float $oldPoints,
        public readonly ?float $newPoints,
        public readonly bool $wasSeen,
        public readonly bool $isKept,
    ) {}
}
