<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Modules\Notifications\Models\NotificationSettings;
use Modules\Users\Data\UserContactData;

/**
 * One person and everything that decides how to reach them.
 */
final readonly class Recipient
{
    /**
     * @param  list<int>  $deviceIds  the devices with push
     * @param  array<string, bool>  $choices  the person's own choice for this type, keyed by channel
     */
    public function __construct(
        public UserContactData $contact,
        public NotificationSettings $settings,
        public array $deviceIds,
        public array $choices,
        public bool $hasMutedCourse,
    ) {}
}
