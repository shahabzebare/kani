<?php

declare(strict_types=1);

namespace Modules\Notifications\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Notifications\Jobs\RunSendSummary;
use Modules\Notifications\Models\NotificationSettings;
use Modules\Users\Contracts\UserContacts;

/**
 * Finds the people whose hour for the daily summary has come. Runs every hour, and catches up when it was down.
 */
final readonly class QueueSummaries
{
    public function __construct(private UserContacts $contacts) {}

    public function handle(): void
    {
        $waiting = DB::table('notification_deliveries as d')
            ->join('notifications as n', 'n.id', '=', 'd.notification_id')
            ->where('d.status', 'digest')
            ->groupBy('n.user_id')
            ->selectRaw('n.user_id, min(d.created_at) as since')
            ->pluck('since', 'n.user_id');

        foreach ($waiting->chunk(1000) as $chunk) {
            $ids = array_values(array_filter($chunk->keys()->all(), is_int(...)));
            $settings = NotificationSettings::query()->ofMany($ids);
            $contacts = $this->contacts->findMany($ids);

            foreach ($chunk as $userId => $since) {
                $zone = ($contacts[$userId] ?? null)->timeZone ?? config()->string('kani.time_zone');

                if (is_int($userId) && is_string($since) && $this->isDue($settings[$userId] ?? null, $zone, CarbonImmutable::parse($since))) {
                    dispatch(new RunSendSummary($userId));
                }
            }
        }
    }

    /**
     * Whether the chosen hour has passed since the first message began to wait. Somebody who no longer wants a summary
     * gets a last one now.
     */
    private function isDue(?NotificationSettings $settings, string $timeZone, CarbonImmutable $since): bool
    {
        if (! $settings instanceof NotificationSettings || ! $settings->wantsSummary()) {
            return true;
        }

        $now = now()->toImmutable()->setTimezone($timeZone);
        $today = $now->setTime($settings->digest_hour, 0);

        return $since < ($today > $now ? $today->subDay() : $today);
    }
}
