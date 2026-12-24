<?php

declare(strict_types=1);

namespace Modules\Notifications\Data;

use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\Different;
use Spatie\LaravelData\Attributes\Validation\RequiredIf;
use Spatie\LaravelData\Data;

/**
 * When a person wants to be reached, by the clock of their own time zone.
 */
final class TimingData extends Data
{
    public function __construct(
        public readonly bool $dailySummary,
        #[Between(0, 23)]
        public readonly int $summaryHour,
        public readonly bool $quietHours,
        #[RequiredIf('quietHours', true), DateFormat('H:i')]
        public readonly ?string $quietFrom,
        #[RequiredIf('quietHours', true), DateFormat('H:i'), Different('quietFrom')]
        public readonly ?string $quietTo,
    ) {}
}
