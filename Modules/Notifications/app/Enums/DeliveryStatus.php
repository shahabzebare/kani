<?php

declare(strict_types=1);

namespace Modules\Notifications\Enums;

/**
 * How far one message on one channel is.
 */
enum DeliveryStatus: string
{
    case Pending = 'pending';
    /** Waits for its time: the end of quiet hours, or the next try. */
    case Deferred = 'deferred';
    /** Waits for the daily summary. */
    case Summary = 'digest';
    /** A worker has it. It never goes back to pending by itself, because nobody can tell whether it has left. */
    case Sending = 'sending';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';
    case Skipped = 'skipped';
}
