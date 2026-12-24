<?php

declare(strict_types=1);

namespace Modules\Notifications\Enums;

/**
 * The ways out of the app. The list in the app itself is always on and is not one of them.
 */
enum Channel: string
{
    case Email = 'email';
    case Push = 'push';
    case WhatsApp = 'whatsapp';
}
