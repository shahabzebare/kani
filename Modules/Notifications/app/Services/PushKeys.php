<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

/**
 * The key pair that push services know this site by.
 */
final readonly class PushKeys
{
    public function areSet(): bool
    {
        return $this->public() !== null && is_string(config('notifications.push.private_key'));
    }

    public function public(): ?string
    {
        $key = config('notifications.push.public_key');

        return is_string($key) && $key !== '' ? $key : null;
    }

    /**
     * @return array{subject: string, publicKey: string, privateKey: string}
     */
    public function all(): array
    {
        return [
            'subject' => config()->string('notifications.push.subject'),
            'publicKey' => config()->string('notifications.push.public_key'),
            'privateKey' => config()->string('notifications.push.private_key'),
        ];
    }
}
