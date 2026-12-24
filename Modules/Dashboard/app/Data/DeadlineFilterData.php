<?php

declare(strict_types=1);

namespace Modules\Dashboard\Data;

use Modules\Dashboard\Enums\DeadlineView;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

final class DeadlineFilterData extends Data
{
    public function __construct(
        public readonly DeadlineView $view = DeadlineView::All,
        #[Min(1)]
        public readonly int $page = 1,
    ) {}
}
