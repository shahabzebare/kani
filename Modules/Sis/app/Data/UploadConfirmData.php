<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use Spatie\LaravelData\Data;

final class UploadConfirmData extends Data
{
    public function __construct(
        /** Also change people who are in Kani already. */
        public readonly bool $updates,
        /** Rows with problems stay out. Somebody has to say so. */
        public readonly bool $leavesOutProblems = false,
    ) {}
}
