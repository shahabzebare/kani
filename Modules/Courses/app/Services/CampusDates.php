<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Carbon\CarbonImmutable;

/**
 * Turns the calendar days people pick into points in time, at the university's clock.
 */
final readonly class CampusDates
{
    public function startOf(string $day): CarbonImmutable
    {
        return CarbonImmutable::parse($day, $this->zone())->startOfDay()->utc();
    }

    public function endOf(string $day): CarbonImmutable
    {
        return CarbonImmutable::parse($day, $this->zone())->endOfDay()->startOfSecond()->utc();
    }

    /**
     * "2026-10-04", for a date field.
     */
    public function day(CarbonImmutable $moment): string
    {
        return $moment->setTimezone($this->zone())->toDateString();
    }

    public function today(): string
    {
        return $this->day(CarbonImmutable::now());
    }

    private function zone(): string
    {
        return config()->string('kani.time_zone');
    }
}
