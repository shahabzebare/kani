<?php

declare(strict_types=1);

namespace Modules\Reports\Services;

use Carbon\CarbonImmutable;
use Modules\Reports\Enums\QuietDays;

final readonly class Quiet
{
    /**
     * The start of the day this many days ago, at the university's clock.
     */
    public function since(QuietDays $days): CarbonImmutable
    {
        return CarbonImmutable::now(config()->string('kani.time_zone'))->startOfDay()->subDays($days->value)->utc();
    }

    /**
     * For a file: the moment of the last activity, or "Never".
     */
    public function lastActive(?string $at): CarbonImmutable|string
    {
        if ($at === null) {
            return __('reports.inactive.never');
        }

        return CarbonImmutable::parse($at);
    }
}
