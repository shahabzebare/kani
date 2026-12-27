<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Modules\Quizzes\Enums\Correction;
use Spatie\LaravelData\Data;

final class RegradeChoiceData extends Data
{
    public function __construct(
        public readonly int $questionId,
        public readonly Correction $correction,
    ) {}
}
