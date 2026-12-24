<?php

declare(strict_types=1);

namespace Modules\Notifications\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\ChannelRule;
use Modules\Notifications\Services\ChannelRules;

/**
 * Remembers what a person wants, for the types where the university leaves the choice to them.
 */
final readonly class SavePreference
{
    public function __construct(private ChannelRules $rules) {}

    /**
     * @param  list<string>  $types
     */
    public function handle(int $userId, array $types, Channel $channel, bool $enabled): void
    {
        $rules = $this->rules->all();
        $open = array_filter(
            array_unique($types),
            fn (string $type): bool => in_array($rules[$type][$channel->value] ?? null, [ChannelRule::DefaultOn, ChannelRule::DefaultOff], true),
        );

        DB::table('notification_preferences')->upsert(array_values(array_map(fn (string $type): array => [
            'user_id' => $userId,
            'type_key' => $type,
            'channel' => $channel->value,
            'enabled' => $enabled,
            'updated_at' => now(),
        ], $open)), ['user_id', 'type_key', 'channel'], ['enabled', 'updated_at']);
    }
}
