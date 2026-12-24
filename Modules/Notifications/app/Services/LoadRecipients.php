<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Illuminate\Support\Facades\DB;
use Modules\Notifications\Models\NotificationSettings;
use Modules\Notifications\Models\PushSubscription;
use Modules\Users\Contracts\UserContacts;

/**
 * Reads everything about many people at once: five queries, however many they are.
 */
final readonly class LoadRecipients
{
    public function __construct(private UserContacts $contacts) {}

    /**
     * @param  list<int>  $userIds
     * @return array<int, Recipient> keyed by user id. People whose account is not active are left out
     */
    public function of(array $userIds, string $type, ?int $courseId): array
    {
        $contacts = $this->contacts->findMany($userIds);
        $ids = array_keys($contacts);

        if ($ids === []) {
            return [];
        }

        $settings = NotificationSettings::query()->ofMany($ids);
        $devices = PushSubscription::query()->idsByUser($ids);
        $choices = $this->choices($ids, $type);
        $muted = $courseId === null ? [] : $this->muted($ids, $courseId);
        $people = [];

        foreach ($contacts as $id => $contact) {
            $people[$id] = new Recipient(
                contact: $contact,
                settings: $settings[$id] ?? new NotificationSettings(['user_id' => $id]),
                deviceIds: $devices[$id] ?? [],
                choices: $choices[$id] ?? [],
                hasMutedCourse: isset($muted[$id]),
            );
        }

        return $people;
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, array<string, bool>>
     */
    private function choices(array $ids, string $type): array
    {
        $choices = [];
        $rows = DB::table('notification_preferences')->where('type_key', $type)->whereIntegerInRaw('user_id', $ids)->get(['user_id', 'channel', 'enabled']);

        /** @var object{user_id: int, channel: string, enabled: bool} $row */
        foreach ($rows as $row) {
            $choices[$row->user_id][$row->channel] = $row->enabled;
        }

        return $choices;
    }

    /**
     * @param  list<int>  $ids
     * @return array<array-key, mixed> with the ids of the people as keys
     */
    private function muted(array $ids, int $courseId): array
    {
        return DB::table('course_notification_mutes')
            ->where('course_id', $courseId)
            ->whereIntegerInRaw('user_id', $ids)
            ->whereRaw('coalesce(muted_until > now(), true)')
            ->pluck('user_id')
            ->flip()
            ->all();
    }
}
