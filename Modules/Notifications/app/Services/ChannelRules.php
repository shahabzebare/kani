<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Notifications\Data\NotificationTypeData;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\ChannelRule;

/**
 * What the university decided for each type and channel.
 */
final readonly class ChannelRules
{
    /**
     * @return array<string, ChannelRule>|null keyed by channel, or null when the type is switched off
     */
    public function of(string $type): ?array
    {
        return $this->all($type)[$type] ?? null;
    }

    /**
     * @return array<string, array<string, ChannelRule>> the types that are on, keyed by type and channel
     */
    public function all(?string $type = null): array
    {
        $rows = DB::table('notification_types as t')
            ->leftJoin('notification_type_channels as c', 'c.type_key', '=', 't.key')
            ->where('t.enabled', true)
            ->when($type !== null, fn (Builder $query): Builder => $query->where('t.key', $type))
            ->get(['t.key', 'c.channel', 'c.state']);
        $rules = [];

        /** @var object{key: string, channel: string|null, state: string|null} $row */
        foreach ($rows as $row) {
            $rules[$row->key] ??= [];

            if ($row->channel !== null && $row->state !== null) {
                $rules[$row->key][$row->channel] = ChannelRule::from($row->state);
            }
        }

        return $rules;
    }

    /**
     * @return array<string, ChannelRule> what the code starts with, keyed by channel
     */
    public function defaults(NotificationTypeData $type): array
    {
        return array_filter([
            Channel::Email->value => $type->email,
            Channel::Push->value => $type->push,
            Channel::WhatsApp->value => $type->whatsApp,
        ]);
    }
}
