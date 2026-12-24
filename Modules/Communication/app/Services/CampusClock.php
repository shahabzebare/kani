<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Carbon\CarbonImmutable;

/**
 * Turns what people pick in date and time fields into points in time, at the university's clock, and back.
 */
final readonly class CampusClock
{
    /** What a browser's date and time field sends: "2027-01-03T23:59". */
    public const string MOMENT = 'Y-m-d\TH:i';

    public function read(?string $moment): ?CarbonImmutable
    {
        return $moment === null ? null : CarbonImmutable::parse($moment, $this->zone())->utc();
    }

    public function write(?CarbonImmutable $moment): ?string
    {
        return $moment?->setTimezone($this->zone())->format(self::MOMENT);
    }

    /**
     * The last second of a day such as "2027-01-03".
     */
    public function endOf(?string $day): ?CarbonImmutable
    {
        return $day === null ? null : CarbonImmutable::parse($day, $this->zone())->endOfDay()->startOfSecond()->utc();
    }

    public function day(?CarbonImmutable $moment): ?string
    {
        return $moment?->setTimezone($this->zone())->toDateString();
    }

    private function zone(): string
    {
        return config()->string('kani.time_zone');
    }
}
