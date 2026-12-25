<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

final class GroupFormData extends Data
{
    public function __construct(
        #[Max(100)]
        public readonly string $name,
    ) {}
}
