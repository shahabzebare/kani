<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

final readonly class MessageIds
{
    /**
     * The part of a WhatsApp message id that stays the same. "true_9647501234567@c.us_3EB0F1" can come back as
     * "true_123456@lid_3EB0F1" when WhatsApp hides the number.
     */
    public function short(string $id): string
    {
        return explode('_', $id)[2] ?? $id;
    }
}
