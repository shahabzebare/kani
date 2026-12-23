<?php

declare(strict_types=1);

namespace Modules\Courses\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class ContentItemAdded implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public int $courseId,
        public int $itemId,
        public string $type,
        public int $userId,
    ) {}
}
