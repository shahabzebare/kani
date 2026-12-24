<?php

declare(strict_types=1);

namespace Modules\Communication\Data;

use Modules\Communication\Enums\BoardMode;
use Modules\Courses\Data\ActivityDetailsData;
use Spatie\LaravelData\Data;

final class BoardFormData extends Data
{
    public function __construct(
        public readonly ActivityDetailsData $details,
        public readonly BoardMode $mode = BoardMode::Open,
    ) {}
}
