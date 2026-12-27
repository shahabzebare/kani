<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Quizzes\Enums\Correction;

/**
 * How answers to one version of a question are marked after a correction.
 */
final readonly class MarkingRule
{
    public function __construct(
        public Correction $correction,
        /** Null when everybody gets the full mark. */
        public ?int $gradedVersionId = null,
    ) {}
}
