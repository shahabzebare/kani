<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Http\Request;
use Modules\Users\Data\NewPasswordData;
use Modules\Users\Models\User;
use Modules\Users\Services\CurrentPassword;
use Modules\Users\Services\SessionRegistry;

final readonly class ChangeOwnPassword
{
    public function __construct(
        private CurrentPassword $currentPassword,
        private SetPassword $setPassword,
        private SessionRegistry $sessions,
    ) {}

    public function handle(User $user, NewPasswordData $data, Request $request): void
    {
        // Somebody with a temporary password typed it a moment ago to sign in.
        if (! $user->must_change_password) {
            $this->currentPassword->confirm($user, (string) $data->currentPassword);
        }

        $this->setPassword->handle($user, $data->password, $this->sessions->currentHash($request));
    }
}
