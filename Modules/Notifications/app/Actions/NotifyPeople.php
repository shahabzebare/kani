<?php

declare(strict_types=1);

namespace Modules\Notifications\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Notifications\Data\NotificationData;
use Modules\Notifications\Data\NotificationTypeData;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\DeliveryStatus;
use Modules\Notifications\Enums\Priority;
use Modules\Notifications\Services\Catalogue;
use Modules\Notifications\Services\ChannelRules;
use Modules\Notifications\Services\ChooseChannels;
use Modules\Notifications\Services\DeliveryQueue;
use Modules\Notifications\Services\LoadRecipients;
use Modules\Notifications\Services\Recipient;
use Modules\Notifications\Services\StoreDeliveries;
use Modules\Notifications\Services\WriteMessage;

/**
 * Puts a notification into the lists of up to 500 people, and decides for each of them where else it goes. It takes the
 * same number of queries for one person as for 500.
 */
final readonly class NotifyPeople
{
    private const int EXCERPT_LENGTH = 300;

    public function __construct(
        private Catalogue $catalogue,
        private ChannelRules $rules,
        private LoadRecipients $recipients,
        private ChooseChannels $choose,
        private StoreDeliveries $deliveries,
        private DeliveryQueue $queue,
        private FallBack $fallBack,
    ) {}

    /**
     * Running it again reaches only those who have no such notification yet.
     *
     * @param  list<int>  $userIds
     */
    public function handle(NotificationData $notification, array $userIds): void
    {
        $type = $this->catalogue->get($notification->type);
        $rules = $this->rules->of($type->key);

        if ($rules === null) {
            return;
        }

        if ($notification->actorId !== null && ! $type->tellsActor) {
            $userIds = array_values(array_diff($userIds, [$notification->actorId]));
        }

        $people = $this->recipients->of($userIds, $type->key, $notification->courseId);

        if ($people === []) {
            return;
        }

        // Nothing is sent before both are stored. If the worker stops right after, RunReleaseDeliveries goes on.
        $stored = DB::transaction(function () use ($notification, $type, $rules, $people): array {
            $planned = [];

            foreach ($this->insert($notification, $type, $people) as $notificationId => $userId) {
                $planned[$notificationId] = $this->choose->for($people[$userId], $type, $rules, now()->toImmutable());
            }

            return $this->deliveries->store($planned);
        });

        $this->send($stored, $type->priority);
    }

    /**
     * @param  list<array{id: int, channel: Channel, status: DeliveryStatus}>  $stored
     */
    private function send(array $stored, Priority $priority): void
    {
        foreach (Channel::cases() as $channel) {
            $ready = array_filter($stored, fn (array $row): bool => $row['channel'] === $channel && $row['status'] === DeliveryStatus::Pending);
            $this->queue->push(array_column($ready, 'id'), $channel, $priority);
        }

        foreach ($stored as $row) {
            if ($row['channel'] === Channel::WhatsApp && $row['status'] === DeliveryStatus::Skipped) {
                $this->fallBack->handle($row['id']);
            }
        }
    }

    /**
     * @param  array<int, Recipient>  $people
     * @return array<int, int> the user ids, keyed by the id of their new notification
     */
    private function insert(NotificationData $notification, NotificationTypeData $type, array $people): array
    {
        $rows = DB::select(<<<'SQL'
            insert into notifications (user_id, muted, type_key, priority, dedupe_key, actor_id, course_id, content_item_id,
                                       subject_id, link_route, link_params, params)
            select person.id, person.muted, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
            from unnest(?::bigint[], ?::boolean[]) as person (id, muted)
            order by person.id
            on conflict do nothing
            returning id, user_id
            SQL, [
            $type->key,
            $type->priority->value,
            $notification->key,
            $notification->actorId,
            $notification->courseId,
            $notification->contentItemId,
            $notification->subjectId,
            $notification->route,
            json_encode((object) $notification->routeParams, JSON_THROW_ON_ERROR),
            json_encode((object) $this->params($notification), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            '{'.implode(',', array_keys($people)).'}',
            '{'.implode(',', array_map(fn (Recipient $person): string => $person->hasMutedCourse ? 't' : 'f', $people)).'}',
        ], useReadPdo: false);
        $ids = [];

        /** @var object{id: int, user_id: int} $row */
        foreach ($rows as $row) {
            $ids[$row->id] = $row->user_id;
        }

        return $ids;
    }

    /**
     * @return array<string, string|int|array{at: string}>
     */
    private function params(NotificationData $notification): array
    {
        $params = array_map(
            fn (mixed $value): string|int|array => is_string($value) || is_int($value) ? $value : ['at' => $value->toIso8601String()],
            $notification->params,
        );

        if ($notification->excerpt !== null && mb_trim($notification->excerpt) !== '') {
            $params[WriteMessage::EXCERPT] = Str::limit(mb_trim($notification->excerpt), self::EXCERPT_LENGTH, '…');
        }

        return $params;
    }
}
