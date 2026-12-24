<?php

declare(strict_types=1);

namespace Modules\Notifications\Channels;

use Modules\Notifications\Enums\Reason;

/**
 * What became of one try. "Unconfirmed" means that nobody knows whether the message has left.
 */
final readonly class Outcome
{
    private function __construct(
        public bool $isSent,
        public bool $canRetry = false,
        public ?Reason $reason = null,
        public ?string $providerId = null,
        public ?string $error = null,
    ) {}

    public static function sent(?string $providerId = null): self
    {
        return new self(isSent: true, providerId: $providerId);
    }

    /**
     * It certainly didn't leave, and may work later.
     */
    public static function tryLater(string $error): self
    {
        return new self(isSent: false, canRetry: true, reason: Reason::ProviderError, error: $error);
    }

    public static function failed(Reason $reason, string $error): self
    {
        return new self(isSent: false, reason: $reason, error: $error);
    }
}
