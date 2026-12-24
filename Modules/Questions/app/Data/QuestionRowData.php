<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Carbon\CarbonImmutable;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Enums\VersionSource;
use Modules\Questions\Enums\VersionStatus;
use Spatie\LaravelData\Data;

/**
 * One line of the question bank.
 */
final class QuestionRowData extends Data
{
    /**
     * @param  list<string>  $tags
     */
    public function __construct(
        public readonly int $id,
        public readonly int $categoryId,
        public readonly QuestionKind $kind,
        public readonly string $name,
        public readonly VersionStatus $status,
        public readonly VersionSource $source,
        public readonly int $version,
        public readonly float $mark,
        public readonly array $tags,
        public readonly int $uses,
        /** False while no version is ready, so a quiz can't take it yet. */
        public readonly bool $isUsable,
        public readonly CarbonImmutable $updatedAt,
    ) {}
}
