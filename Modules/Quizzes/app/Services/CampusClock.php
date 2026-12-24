<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Carbon\CarbonImmutable;

/**
 * Turns what people pick in a date and time field into points in time, at the university's clock.
 */
final readonly class CampusClock
{
    private const string FIELD = 'Y-m-d\TH:i';

    public function read(?string $field): ?CarbonImmutable
    {
        return $field === null ? null : CarbonImmutable::createFromFormat('!'.self::FIELD, $field, $this->zone())?->utc();
    }

    public function write(?CarbonImmutable $moment): ?string
    {
        return $moment?->setTimezone($this->zone())->format(self::FIELD);
    }

    private function zone(): string
    {
        return config()->string('kani.time_zone');
    }
}
