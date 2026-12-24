<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Carbon\CarbonImmutable;
use Modules\Quizzes\Enums\LateDecision;
use Spatie\LaravelData\Data;

final class LateAnswerData extends Data
{
    /**
     * @param  array<string, mixed>  $answer
     */
    public function __construct(
        public readonly int $id,
        public readonly int $position,
        public readonly CarbonImmutable $receivedAt,
        public readonly array $answer,
        public readonly LateDecision $decision,
    ) {}
}
