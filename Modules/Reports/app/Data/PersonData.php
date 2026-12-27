<?php

declare(strict_types=1);

namespace Modules\Reports\Data;

use Spatie\LaravelData\Data;

final class PersonData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        /** Null when the reader may not see it. */
        public readonly ?string $studentNumber,
        /** A page about this student that the reader may open. */
        public readonly ?string $url,
    ) {}
}
