<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Modules\Users\Data\ProfileChangeData;
use Modules\Users\Events\AccountUpdated;
use Modules\Users\Models\User;
use Modules\Users\Services\BuildSearchText;
use Modules\Users\Services\NormalisePhone;

final readonly class UpdateProfile
{
    public function __construct(
        private NormalisePhone $phone,
        private BuildSearchText $searchText,
    ) {}

    public function handle(User $user, ProfileChangeData $data): void
    {
        $old = $user->phone;
        $user->fill(['phone' => $this->phone->normalise($data->phone), 'timezone' => $data->timezone]);

        if ($user->phone !== $old) {
            $user->fill(['phone_verified_at' => null, 'name_search' => $this->searchText->of($user)]);
            event(new AccountUpdated($user->id, $user->id, ['phone' => [$old, $user->phone]]));
        }

        $user->save();
    }
}
