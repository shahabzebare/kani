<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Carbon\CarbonImmutable;

/**
 * Turns the date and time a teacher picks into a point in time, at the university's clock, and back.
 */
final readonly class CampusClock
{
    /** What a browser's date and time field sends: "2027-01-03T23:59". */
    public const string FORMAT = 'Y-m-d\TH:i';

    public function read(?string $local): ?CarbonImmutable
    {
        return $local === null ? null : CarbonImmutable::parse($local, $this->zone())->utc();
    }

    public function write(?CarbonImmutable $moment): ?string
    {
        return $moment?->setTimezone($this->zone())->format(self::FORMAT);
    }

    private function zone(): string
    {
        return config()->string('kani.time_zone');
    }
}
