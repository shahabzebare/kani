<?php

declare(strict_types=1);

namespace Modules\Reports\Data;

use Modules\Reports\Enums\ReportKind;
use Spatie\LaravelData\Data;

final class ReportLinkData extends Data
{
    public function __construct(
        public readonly ReportKind $kind,
        public readonly string $url,
    ) {}
}
