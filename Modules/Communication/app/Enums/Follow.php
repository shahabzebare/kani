<?php

declare(strict_types=1);

namespace Modules\Communication\Enums;

/**
 * What a person chose for one topic. Without a choice, writing in a topic makes them follow it.
 */
enum Follow: string
{
    case Following = 'following';
    case Muted = 'muted';
}
