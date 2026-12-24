<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Modules\Grades\Enums\CellFlag;
use Spatie\LaravelData\Data;

/**
 * One student's mark in one column.
 */
final class CellData extends Data
{
    /**
     * @param  list<CellFlag>  $flags
     */
    public function __construct(
        /** The mark that counts, such as "8.5". */
        public readonly ?string $points,
        /** Goes up with every change. Send it back when saving. */
        public readonly int $version,
        public readonly array $flags,
    ) {}
}
