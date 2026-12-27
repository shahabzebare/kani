<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Data;

final class ClassColumnData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
    ) {}
}
