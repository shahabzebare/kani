<?php

declare(strict_types=1);

namespace Modules\Notifications\Channels;

use Modules\Notifications\Data\MessageData;
use Modules\Notifications\Models\Delivery;
use Modules\Users\Data\UserContactData;

/**
 * One way out of the app.
 */
interface Sender
{
    public function send(Delivery $delivery, MessageData $message, UserContactData $contact): Outcome;
}
