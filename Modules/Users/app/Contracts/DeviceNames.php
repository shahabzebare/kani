<?php

declare(strict_types=1);

namespace Modules\Users\Contracts;

/**
 * Names a device well enough for its owner to recognise it in a list, such as "Chrome · Android".
 */
interface DeviceNames
{
    /**
     * Null when nothing about it is known.
     */
    public function of(string $userAgent): ?string;
}
