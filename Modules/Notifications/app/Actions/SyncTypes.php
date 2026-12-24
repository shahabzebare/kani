<?php

declare(strict_types=1);

namespace Modules\Notifications\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Notifications\Services\Catalogue;
use Modules\Notifications\Services\ChannelRules;

/**
 * Writes the types that the modules declare into the database. What the university has changed stays as it is.
 */
final readonly class SyncTypes
{
    public function __construct(
        private Catalogue $catalogue,
        private ChannelRules $rules,
    ) {}

    public function handle(): void
    {
        $types = [];
        $channels = [];

        foreach ($this->catalogue->all() as $type) {
            $types[] = [
                'key' => $type->key,
                'category' => $type->category->value,
                'priority' => $type->priority->value,
                'digestible' => $type->inSummary,
                'notify_actor' => $type->tellsActor,
                'retired_at' => null,
            ];

            foreach ($this->rules->defaults($type) as $channel => $rule) {
                $channels[] = ['type_key' => $type->key, 'channel' => $channel, 'state' => $rule->value, 'code_default_state' => $rule->value];
            }
        }

        DB::transaction(function () use ($types, $channels): void {
            DB::table('notification_types')->upsert($types, ['key'], ['category', 'priority', 'digestible', 'notify_actor', 'retired_at']);
            DB::table('notification_types')->whereNotIn('key', array_column($types, 'key'))->whereNull('retired_at')->update(['retired_at' => now()]);

            // A rule that nobody has touched follows the new default.
            DB::table('notification_type_channels')->upsert($channels, ['type_key', 'channel'], [
                'state' => DB::raw('case when notification_type_channels.updated_by is null then excluded.state else notification_type_channels.state end'),
                'code_default_state' => DB::raw('excluded.code_default_state'),
            ]);
        });
    }
}
