<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Users\Enums\AccountMessage;
use Modules\Users\Enums\TokenPurpose;
use Modules\Users\Events\AccountUpdated;
use Modules\Users\Models\AccountToken;
use Modules\Users\Models\User;
use Modules\Users\Services\BuildSearchText;
use Modules\Users\Services\MailAccount;

final readonly class ConfirmEmailChange
{
    public function __construct(
        private BuildSearchText $searchText,
        private MailAccount $mail,
    ) {}

    /**
     * False when the link no longer works or the address has been taken in the meantime.
     */
    public function handle(string $token): bool
    {
        return DB::transaction(function () use ($token): bool {
            $link = AccountToken::query()->lockForUpdate()->findUsable($token, TokenPurpose::EmailChange);

            if ($link === null || User::query()->hasEmail((string) $link->payload)->whereKeyNot($link->user_id)->exists()) {
                return false;
            }

            $user = User::query()->lockForUpdate()->findOrFail($link->user_id);
            $old = $user->email;

            if ($old !== $link->payload) {
                $this->mail->verified($user, AccountMessage::EmailChanged);
            }

            $link->update(['used_at' => now()]);
            $user->fill(['email' => $link->payload, 'email_verified_at' => now()]);
            $user->update(['name_search' => $this->searchText->of($user)]);

            event(new AccountUpdated($user->id, $user->id, ['email' => [$old, $user->email]]));

            return true;
        });
    }
}
