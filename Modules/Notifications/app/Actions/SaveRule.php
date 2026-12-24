<?php

declare(strict_types=1);

namespace Modules\Notifications\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\ChannelRule;

/**
 * Changes what the university allows. What people chose for themselves stays stored, and counts again when they may
 * choose again.
 */
final readonly class SaveRule
{
    public function handle(string $type, Channel $channel, ChannelRule $rule, int $userId): void
    {
        throw_if(
            $channel === Channel::WhatsApp && $rule === ChannelRule::Required,
            ValidationException::withMessages(['rule' => __('notifications.rules.whatsapp_consent')]),
        );

        $changed = DB::table('notification_type_channels')->where('type_key', $type)->where('channel', $channel->value)
            ->update(['state' => $rule->value, 'updated_by' => $userId, 'updated_at' => now()]);

        abort_if($changed === 0, 404);
    }
}
