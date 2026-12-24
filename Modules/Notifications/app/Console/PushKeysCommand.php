<?php

declare(strict_types=1);

namespace Modules\Notifications\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

#[Signature('kani:push-keys')]
#[Description('Make the keys that web push needs, for the .env file')]
final class PushKeysCommand extends Command
{
    public function handle(): int
    {
        ['publicKey' => $public, 'privateKey' => $private] = VAPID::createVapidKeys();

        $this->components->info('Add these lines to .env. Keep the private key secret, and never change the keys without need: every device would have to turn push on again.');
        $this->line(sprintf("VAPID_PUBLIC_KEY=%s\nVAPID_PRIVATE_KEY=%s", ...array_filter([$public, $private], is_string(...))));

        return self::SUCCESS;
    }
}
