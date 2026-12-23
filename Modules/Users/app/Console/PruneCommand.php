<?php

declare(strict_types=1);

namespace Modules\Users\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Modules\Users\Models\AccountToken;
use Modules\Users\Models\UserSession;

#[Signature('users:prune')]
#[Description('Delete the records of sessions and links that ended')]
final class PruneCommand extends Command
{
    private const int KEEP_LINKS_DAYS = 7;

    public function handle(): int
    {
        // Activity is recorded every five minutes, so wait a little longer than a session lives.
        UserSession::query()->where('last_activity_at', '<', now()->subMinutes(config()->integer('session.lifetime') + 10))->delete();
        AccountToken::query()->where('expires_at', '<', now()->subDays(self::KEEP_LINKS_DAYS))->delete();

        return self::SUCCESS;
    }
}
