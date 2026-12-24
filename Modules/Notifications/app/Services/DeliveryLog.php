<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Modules\Notifications\Data\DeliveryFilterData;
use Modules\Notifications\Data\DeliveryRowData;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\DeliveryStatus;
use Modules\Notifications\Models\Delivery;
use Modules\Notifications\Models\Notification;
use Modules\Notifications\Queries\DeliveryQuery;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UserSummaryData;

/**
 * What was sent to whom, newest first. It says what a message was about and never shows its text.
 */
final readonly class DeliveryLog
{
    private const int PER_PAGE = 50;

    private const int PEOPLE = 50;

    public function __construct(
        private UserDirectory $people,
        private Catalogue $catalogue,
    ) {}

    /**
     * @return array{rows: list<DeliveryRowData>, next: int|null}
     */
    public function page(DeliveryFilterData $filter): array
    {
        $query = Delivery::query()->with('notification')->orderByDesc('id')->limit(self::PER_PAGE + 1);
        $this->narrow($query, $filter);

        $found = $query->get();
        $shown = $found->take(self::PER_PAGE);
        $names = $this->people->findMany(array_values(array_unique($shown->map(fn (Delivery $delivery): int => $delivery->notification->user_id)->all())));

        return [
            'rows' => array_values($shown->map(fn (Delivery $delivery): DeliveryRowData => $this->row($delivery, $names[$delivery->notification->user_id] ?? null))->all()),
            'next' => $found->count() > self::PER_PAGE ? $shown->last()?->id : null,
        ];
    }

    private function narrow(DeliveryQuery $query, DeliveryFilterData $filter): void
    {
        if ($filter->search !== null && mb_trim($filter->search) !== '') {
            $ids = array_column($this->people->search($filter->search, self::PEOPLE), 'id');
            $query->whereIn('notification_id', Notification::query()->select('id')->whereIn('user_id', $ids));
        }

        if ($filter->channel instanceof Channel) {
            $query->on($filter->channel);
        }

        if ($filter->status instanceof DeliveryStatus) {
            $query->withStatus($filter->status);
        }

        if ($filter->before !== null) {
            $query->where('id', '<', $filter->before);
        }
    }

    private function row(Delivery $delivery, ?UserSummaryData $person): DeliveryRowData
    {
        $texts = $this->catalogue->find($delivery->notification->type_key)?->texts;

        return new DeliveryRowData(
            id: $delivery->id,
            person: $person->name ?? '',
            username: $person->username ?? '',
            about: $texts === null ? $delivery->notification->type_key : __("{$texts}.name"),
            channel: $delivery->channel,
            status: $delivery->status,
            reason: $delivery->reason === null ? null : (string) trans()->get("notifications.reason.{$delivery->reason->value}"),
            createdAt: $delivery->created_at->toIso8601String(),
            sentAt: $delivery->sent_at?->toIso8601String(),
            readAt: $delivery->read_at?->toIso8601String(),
        );
    }
}
