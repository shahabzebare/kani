<?php

declare(strict_types=1);

namespace Modules\Core\Contracts;

use Modules\Core\Data\AttentionData;

/**
 * Tells the people who run the site about something that waits for them or doesn't work.
 *
 * Tag the implementation with this interface's name in the module's service provider. It runs each time anybody opens
 * the home page, so check first whether this person may act on it, and return nothing without a query when not.
 */
interface ProvidesAttention
{
    /**
     * @return list<AttentionData>
     */
    public function attention(): array;
}
