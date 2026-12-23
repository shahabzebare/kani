<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Data;

/**
 * One value that changed. The page translates the name of the field.
 */
final class HistoryChangeData extends Data
{
    public function __construct(
        public readonly string $field,
        public readonly string|bool|null $old,
        public readonly string|bool|null $new,
    ) {}
}
