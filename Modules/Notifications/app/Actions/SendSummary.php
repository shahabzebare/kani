<?php

declare(strict_types=1);

namespace Modules\Notifications\Actions;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Notifications\Channels\EmailSender;
use Modules\Notifications\Channels\Outcome;
use Modules\Notifications\Data\MessageData;
use Modules\Notifications\Data\SummaryGroupData;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\DeliveryStatus;
use Modules\Notifications\Enums\Reason;
use Modules\Notifications\Mail\NotificationMail;
use Modules\Notifications\Models\Delivery;
use Modules\Notifications\Services\WriteMessage;
use Modules\Users\Contracts\UserContacts;
use Modules\Users\Data\UserContactData;

/**
 * Sends one person a single email about everything that waited and that they have not read in the app.
 */
final readonly class SendSummary
{
    private const int LINES = 50;

    private const int TRIES = 3;

    public function __construct(
        private UserContacts $contacts,
        private WriteMessage $write,
        private EmailSender $email,
    ) {}

    public function handle(int $userId): void
    {
        $contact = $this->contacts->findMany([$userId])[$userId] ?? null;
        $claimed = DB::transaction(fn (): ?array => $this->claim($userId, $contact));

        if ($claimed === null || $contact === null) {
            return;
        }

        ['id' => $id, 'deliveries' => $deliveries] = $claimed;
        $this->record($id, $deliveries, $this->email->deliver($this->mail($id, $deliveries, $contact), $contact));
    }

    /**
     * Takes the waiting messages, so that a second job for the same person finds none.
     *
     * @return array{id: int, deliveries: Collection<int, Delivery>}|null
     */
    private function claim(int $userId, ?UserContactData $contact): ?array
    {
        $waiting = Delivery::query()->with('notification')->withStatus(DeliveryStatus::Summary)->ofUser($userId)->lockForUpdate()->orderByDesc('id')->get();

        if ($contact?->email === null) {
            $this->change($waiting, ['status' => DeliveryStatus::Skipped, 'reason' => Reason::NotConfigured]);

            return null;
        }

        [$read, $unread] = $waiting->partition(fn (Delivery $delivery): bool => $delivery->notification->read_at !== null);
        $this->change($read, ['status' => DeliveryStatus::Skipped, 'reason' => Reason::AlreadyRead]);

        if ($unread->isEmpty()) {
            return null;
        }

        $id = DB::table('email_digests')->insertGetId([
            'user_id' => $userId,
            'max_delivery_id' => $unread->max('id'),
            'item_count' => $unread->count(),
            'status' => 'sending',
            'attempts' => 1 + max(0, ...$unread->map(fn (Delivery $delivery): int => $delivery->attempts)->all()),
        ]);

        $this->change($unread, ['status' => DeliveryStatus::Sending, 'email_digest_id' => $id, 'attempts' => DB::raw('attempts + 1')]);

        return ['id' => $id, 'deliveries' => $unread];
    }

    /**
     * @param  Collection<int, Delivery>  $deliveries
     */
    private function mail(int $id, Collection $deliveries, UserContactData $contact): NotificationMail
    {
        $groups = [];

        foreach ($deliveries->take(self::LINES)->groupBy(fn (Delivery $delivery): int => $delivery->notification->course_id ?? 0) as $ofCourse) {
            $course = $ofCourse->first()?->notification->params['course'] ?? null;

            $groups[] = new SummaryGroupData(is_string($course) ? $course : null, array_values($ofCourse->map(fn (Delivery $delivery): array => [
                'title' => $this->write->of($delivery->notification, $contact->locale, $contact->timeZone)->title,
                'url' => route('notifications.open', $delivery->notification_id),
            ])->all()));
        }

        $more = $deliveries->count() - self::LINES;
        $count = ['count' => (string) $deliveries->count()];

        return new NotificationMail(
            messageId: "summary-{$id}",
            locale: $contact->locale,
            written: new MessageData(
                title: $this->write->text('notifications.summary.title', $count, $contact->locale),
                text: $more > 0 ? $this->write->text('notifications.summary.more', ['count' => (string) $more], $contact->locale) : '',
                excerpt: null,
            ),
            url: route('notifications.index'),
            groups: $groups,
        );
    }

    /**
     * @param  Collection<int, Delivery>  $deliveries
     */
    private function record(int $id, Collection $deliveries, Outcome $outcome): void
    {
        DB::table('email_digests')->where('id', $id)->update($outcome->isSent ? ['status' => 'sent', 'sent_at' => now()] : ['status' => 'failed']);

        if ($outcome->isSent) {
            $this->change($deliveries, ['status' => DeliveryStatus::Sent, 'reason' => null, 'sent_at' => now()]);

            return;
        }

        $error = ['reason' => $outcome->reason, 'last_error' => Str::limit((string) $outcome->error, 990)];
        [$retry, $failed] = $deliveries->partition(fn (Delivery $delivery): bool => $outcome->canRetry && $delivery->attempts + 1 < self::TRIES);

        $this->change($retry, ['status' => DeliveryStatus::Summary, 'email_digest_id' => null, ...$error]);
        $this->change($failed, ['status' => DeliveryStatus::Failed, ...$error]);
    }

    /**
     * @param  Collection<int, Delivery>  $deliveries
     * @param  array<string, mixed>  $values
     */
    private function change(Collection $deliveries, array $values): void
    {
        if ($deliveries->isNotEmpty()) {
            Delivery::query()->on(Channel::Email)->whereKey($deliveries->modelKeys())->update($values);
        }
    }
}
