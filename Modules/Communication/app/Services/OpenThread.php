<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Modules\Communication\Models\DiscussionThread;

/**
 * A topic that a person may read.
 */
final readonly class OpenThread
{
    public function __construct(
        public DiscussionThread $thread,
        public OpenBoard $in,
    ) {}
}
