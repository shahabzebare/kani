<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Spatie\LaravelData\Data;

/**
 * An answer to one version of a question.
 *
 * The answer is {"choice": id} for single choice and true or false, {"choices": [ids]} for multiple choice, and
 * {"text": "…"} for the rest. Null means not answered.
 */
final class AnswerData extends Data
{
    /**
     * @param  array<string, mixed>|null  $answer
     */
    public function __construct(
        public readonly int $versionId,
        public readonly ?array $answer,
    ) {}
}
