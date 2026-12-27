<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use Modules\Sis\Enums\RowStatus;
use Spatie\LaravelData\Data;

final class UploadRowData extends Data
{
    /**
     * @param  list<array{field: string, before: string|null, after: string}>  $changes
     * @param  list<array{code: string, params: array<string, string>}>  $notes
     */
    public function __construct(
        public readonly int $row,
        public readonly ?RowStatus $status,
        public readonly string $name,
        public readonly string $number,
        public readonly ?string $unit,
        public readonly array $changes,
        public readonly array $notes,
        /** The account, when there is one. */
        public readonly ?string $url,
    ) {}
}
