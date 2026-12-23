<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Spatie\LaravelData\Data;

/**
 * Word limits are advice: an essay that breaks them is accepted and the grader is told.
 */
final class EssayContentData extends Data
{
    public function __construct(
        public readonly ?int $minWords = null,
        public readonly ?int $maxWords = null,
        /** The height of the answer box. */
        public readonly int $lines = 10,
        /** Text the student starts from. */
        public readonly ?string $template = null,
        /** Only graders see this. */
        public readonly ?string $graderInfo = null,
    ) {}
}
