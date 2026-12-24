<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Illuminate\Support\Facades\DB;
use Modules\Notifications\Enums\ChannelRule;

/**
 * What the page of the university's rules shows.
 */
final readonly class RulesPage
{
    public function __construct(
        private Catalogue $catalogue,
        private PushKeys $pushKeys,
        private WhatsAppStatus $whatsApp,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function data(): array
    {
        $states = [];

        /** @var object{type_key: string, channel: string, state: string} $row */
        foreach (DB::table('notification_type_channels')->get(['type_key', 'channel', 'state']) as $row) {
            $states[$row->type_key][$row->channel] = ChannelRule::from($row->state);
        }

        $enabled = DB::table('notification_types')->where('enabled', true)->pluck('key')->all();
        $types = [];

        foreach ($this->catalogue->all() as $type) {
            $types[] = [
                'key' => $type->key,
                'name' => __("{$type->texts}.name"),
                'category' => $type->category,
                'priority' => $type->priority,
                'isOn' => in_array($type->key, $enabled, true),
                'rules' => (object) ($states[$type->key] ?? []),
            ];
        }

        return [
            'types' => $types,
            'channels' => [
                'email' => ! in_array(config('mail.default'), ['log', 'array'], true),
                'push' => $this->pushKeys->areSet(),
                'whatsapp' => $this->whatsApp->isAvailable(),
            ],
        ];
    }
}
