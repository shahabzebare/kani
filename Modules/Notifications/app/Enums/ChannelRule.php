<?php

declare(strict_types=1);

namespace Modules\Notifications\Enums;

/**
 * What the university decides for one type on one channel.
 */
enum ChannelRule: string
{
    /** Never sent this way. */
    case Off = 'disallowed';
    /** Each person decides, and it is on until they do. */
    case DefaultOn = 'permitted_on';
    /** Each person decides, and it is off until they do. */
    case DefaultOff = 'permitted_off';
    /** Always sent. Not possible for WhatsApp, which needs the person's consent. */
    case Required = 'forced';
}
