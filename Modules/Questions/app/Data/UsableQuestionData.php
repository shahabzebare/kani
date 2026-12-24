<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Modules\Questions\Enums\QuestionKind;
use Spatie\LaravelData\Data;

/**
 * A question of a bank and the version a new attempt would get.
 */
final class UsableQuestionData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly int $categoryId,
        public readonly QuestionKind $kind,
        public readonly string $name,
        public readonly float $defaultMark,
        /** Null when every version is still a draft. */
        public readonly ?int $versionId,
    ) {}
}
