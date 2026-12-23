<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Users\Data\NewPasswordData;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\TokenPurpose;
use Modules\Users\Models\AccountToken;
use Modules\Users\Models\User;
use Modules\Users\Services\RoleStore;

/**
 * Finishes a password reset or the activation of a new account, then signs the person in.
 */
final readonly class SetPasswordFromLink
{
    public function __construct(
        private SetPassword $setPassword,
        private StartUserSession $startSession,
        private RoleStore $roles,
    ) {}

    public function handle(string $token, NewPasswordData $data, Request $request): void
    {
        $user = DB::transaction(function () use ($token, $data): User {
            $link = AccountToken::query()->lockForUpdate()->findUsable($token, TokenPurpose::PasswordReset, TokenPurpose::Activation);
            $user = $link === null ? null : User::query()->lockForUpdate()->find($link->user_id);

            if ($link === null || $user === null || ! in_array($user->status, [AccountStatus::Active, AccountStatus::Pending], true)) {
                throw ValidationException::withMessages(['password' => __('users.link_expired')]);
            }

            $link->update(['used_at' => now()]);
            // Opening the link also proves that the address is theirs.
            $user->fill(['status' => AccountStatus::Active, 'email_verified_at' => $user->email_verified_at ?? now()]);
            $this->setPassword->handle($user, $data->password);
            $this->roles->forget($user->id);

            return $user;
        });

        $this->startSession->handle($user, $request);
    }
}
