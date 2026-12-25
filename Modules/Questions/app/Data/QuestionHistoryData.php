<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Modules\Questions\Enums\QuestionKind;
use Spatie\LaravelData\Data;

/**
 * A question with all its versions, for a module that has given some of them to students.
 */
final class QuestionHistoryData extends Data
{
    /**
     * @param  array<int, int>  $versions  version id => its number, such as 3 for the third
     */
    public function __construct(
        public readonly int $id,
        public readonly QuestionKind $kind,
        public readonly string $name,
        public readonly array $versions,
        /** What new attempts get. Null when every version is still a draft. */
        public readonly ?int $currentVersionId,
        public readonly string $editUrl,
    ) {}
}
