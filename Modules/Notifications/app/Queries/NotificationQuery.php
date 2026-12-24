<?php

declare(strict_types=1);

namespace Modules\Notifications\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Notifications\Models\Notification;

/**
 * @extends Builder<Notification>
 */
final class NotificationQuery extends Builder
{
    public function of(int $userId): self
    {
        return $this->where('user_id', $userId);
    }

    public function unread(): self
    {
        return $this->whereNull('read_at');
    }
}
