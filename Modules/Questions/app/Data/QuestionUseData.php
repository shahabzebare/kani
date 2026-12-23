<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Spatie\LaravelData\Data;

/**
 * One place that uses a question.
 */
final class QuestionUseData extends Data
{
    public function __construct(
        public readonly string $title,
        public readonly string $url,
        public readonly int $attempts,
    ) {}
}
