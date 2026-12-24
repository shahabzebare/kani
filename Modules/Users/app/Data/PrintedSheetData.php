<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Spatie\LaravelData\Data;

final class PrintedSheetData extends Data
{
    /**
     * @param  list<ActivationSlipData>  $slips
     */
    public function __construct(
        public readonly array $slips,
        /** People on the sheet who need no slip any more. */
        public readonly int $skipped,
        public readonly string $expiresAt,
        public readonly int $prints,
    ) {}
}
