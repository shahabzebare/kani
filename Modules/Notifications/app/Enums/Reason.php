<?php

declare(strict_types=1);

namespace Modules\Notifications\Enums;

/**
 * Why a message waits, failed or was not sent. Their texts are notifications.reason.{value}.
 */
enum Reason: string
{
    case QuietHours = 'quiet_hours';
    case NotConfigured = 'not_configured';
    case ChannelUnavailable = 'channel_unavailable';
    case RateLimited = 'rate_limited';
    case NoLongerRelevant = 'no_longer_relevant';
    case AlreadyRead = 'already_read';
    case Collapsed = 'collapsed';
    case SubscriptionGone = 'subscription_gone';
    case OptedOut = 'opted_out';
    /** The other side said no, and would again. */
    case Refused = 'refused';
    /** The other side was down or busy. */
    case ProviderError = 'provider_error';
    /** The connection broke at a moment when the message may have left already. Sending it again could repeat it. */
    case Unconfirmed = 'unconfirmed';
    /** Sent this way because WhatsApp didn't work. */
    case Fallback = 'fallback';
}
