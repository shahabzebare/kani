<?php

declare(strict_types=1);

namespace Modules\Notifications\Contracts;

use Modules\Notifications\Data\NotificationData;

/**
 * Tells people something in the app and, as each of them prefers, by email, push and WhatsApp.
 *
 * It only puts jobs on a queue, 500 people to a job, so it is safe to call for a whole university while a page waits.
 * Inside a transaction, the jobs are sent after the commit.
 */
interface Notifier
{
    /**
     * People whose account is not active are left out, and so is the actor unless the type says otherwise. Calling this
     * again with the same type and key reaches only those who have not been told yet.
     *
     * @param  list<int>  $userIds
     */
    public function send(NotificationData $notification, array $userIds): void;
}
