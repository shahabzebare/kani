<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Spatie\LaravelData\Data;

final class BankCategoryData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly ?int $parentId,
        public readonly string $name,
        /** 1 for a category at the top. */
        public readonly int $depth,
        /** Questions in this category itself that are not retired. */
        public readonly int $questions,
        /** Those of them that a random draw can use. */
        public readonly int $ready,
    ) {}
}
