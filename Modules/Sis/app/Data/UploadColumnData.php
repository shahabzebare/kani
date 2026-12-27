<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use Modules\Sis\Enums\UploadField;
use Spatie\LaravelData\Data;

final class UploadColumnData extends Data
{
    /**
     * @param  list<string>  $samples  the first few cells
     */
    public function __construct(
        public readonly string $title,
        public readonly ?UploadField $field,
        public readonly array $samples,
        /** Kani never takes passwords or roles from a file, so this column can't be chosen. */
        public readonly bool $isSecret,
    ) {}
}
