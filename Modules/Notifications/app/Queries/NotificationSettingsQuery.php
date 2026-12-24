<?php

declare(strict_types=1);

namespace Modules\Notifications\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Notifications\Models\NotificationSettings;

/**
 * @extends Builder<NotificationSettings>
 */
final class NotificationSettingsQuery extends Builder
{
    /**
     * The person's settings, or the defaults.
     */
    public function of(int $userId): NotificationSettings
    {
        return $this->find($userId) ?? new NotificationSettings(['user_id' => $userId]);
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, NotificationSettings> keyed by user id, only for people who have a row
     */
    public function ofMany(array $userIds): array
    {
        $settings = [];

        foreach ($this->whereIntegerInRaw('user_id', $userIds)->get() as $row) {
            $settings[$row->user_id] = $row;
        }

        return $settings;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function change(int $userId, array $values): void
    {
        $this->updateOrCreate(['user_id' => $userId], $values);
    }
}
