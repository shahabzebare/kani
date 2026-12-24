<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Core\Enums\Locale;
use Modules\Users\Contracts\UserContacts;
use Modules\Users\Data\UserContactData;
use Modules\Users\Events\AccountUpdated;
use Modules\Users\Models\User;
use Modules\Users\Queries\UserQuery;

final readonly class EloquentUserContacts implements UserContacts
{
    public function __construct(
        private FormatUserName $formatName,
        private BuildSearchText $searchText,
    ) {}

    public function findMany(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $contacts = [];
        $people = User::query()->active()->whereIntegerInRaw('id', $ids)
            ->get(['id', 'email', 'email_verified_at', 'phone', 'phone_verified_at', 'locale', 'timezone', ...UserQuery::NAME_COLUMNS]);

        foreach ($people as $user) {
            $locale = $user->locale ?? Locale::from(config()->string('app.locale'));

            $contacts[$user->id] = new UserContactData(
                id: $user->id,
                name: $this->formatName->full($user, $locale),
                locale: $locale,
                timeZone: $user->timezone ?? config()->string('kani.time_zone'),
                email: $user->email_verified_at === null ? null : $user->email,
                phone: $user->phone_verified_at === null ? null : $user->phone,
            );
        }

        return $contacts;
    }

    public function confirmPhone(int $userId, string $phone): void
    {
        $user = User::query()->findOrFail($userId);
        $old = $user->phone;
        $user->fill(['phone' => $phone, 'phone_verified_at' => now()]);
        $user->update(['name_search' => $this->searchText->of($user)]);

        if ($old !== $phone) {
            event(new AccountUpdated($userId, $userId, ['phone' => [$old, $phone]]));
        }
    }

    public function idsByPhone(string $phone): array
    {
        return array_values(array_filter(
            User::query()->active()->where('phone', $phone)->whereNotNull('phone_verified_at')->pluck('id')->all(),
            is_int(...),
        ));
    }
}
