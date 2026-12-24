<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Spatie\LaravelData\Data;

/**
 * A category of a file and where its questions go.
 */
final class ImportCategoryData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        /** 1 for a category right below the chosen one. */
        public readonly int $depth,
        public readonly int $questions,
        /** Null makes a new category. */
        public readonly ?int $categoryId,
    ) {}
}
