<?php

declare(strict_types=1);

namespace Modules\Notifications\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Notifications\Models\PushSubscription;

/**
 * @extends Builder<PushSubscription>
 */
final class PushSubscriptionQuery extends Builder
{
    public function of(int $userId): self
    {
        return $this->where('user_id', $userId);
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, list<int>> the ids of the devices, keyed by user id
     */
    public function idsByUser(array $userIds): array
    {
        $devices = [];

        foreach ($this->whereIntegerInRaw('user_id', $userIds)->orderBy('id')->get(['id', 'user_id']) as $device) {
            $devices[$device->user_id][] = $device->id;
        }

        return $devices;
    }
}
