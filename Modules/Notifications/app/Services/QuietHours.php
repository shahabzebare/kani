<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Carbon\CarbonImmutable;
use Modules\Notifications\Models\NotificationSettings;

/**
 * When a phone may ring, by the clock on its owner's wall.
 */
final readonly class QuietHours
{
    /**
     * The moment the person's quiet hours end, or null when it is not quiet now.
     */
    public function endsAt(NotificationSettings $settings, string $timeZone, CarbonImmutable $now): ?CarbonImmutable
    {
        if (! $settings->quiet_hours_enabled || $settings->quiet_from === null || $settings->quiet_to === null) {
            return null;
        }

        $local = $now->setTimezone($timeZone);
        $from = $local->setTimeFromTimeString($settings->quiet_from);
        $to = $local->setTimeFromTimeString($settings->quiet_to);
        $isQuiet = $from->lessThan($to) ? $local >= $from && $local < $to : $local >= $from || $local < $to;

        if (! $isQuiet) {
            return null;
        }

        return ($to->greaterThan($local) ? $to : $to->addDay())->utc();
    }
}
