<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Spatie\LaravelData\Data;

final class TrueFalseContentData extends Data
{
    public function __construct(
        public readonly bool $correct,
        public readonly ?string $feedbackTrue = null,
        public readonly ?string $feedbackFalse = null,
    ) {}
}
