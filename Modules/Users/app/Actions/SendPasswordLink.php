<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\AccountAction;
use Modules\Users\Enums\AccountMessage;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\TokenPurpose;
use Modules\Users\Services\AccountLocker;
use Modules\Users\Services\MailAccount;
use Modules\Users\Services\SessionRegistry;

/**
 * Staff send the link: to activate a new account, or to choose a new password.
 */
final readonly class SendPasswordLink
{
    public function __construct(
        private CurrentUser $me,
        private AccountLocker $accounts,
        private IssueAccountToken $issueToken,
        private SessionRegistry $sessions,
        private MailAccount $mail,
    ) {}

    public function handle(int $userId): void
    {
        DB::transaction(function () use ($userId): void {
            $user = $this->accounts->lock($userId, AccountAction::ResetPassword);
            $isNew = $user->status === AccountStatus::Pending;

            // A link to an address nobody confirmed could hand the account to a stranger. A new one has nothing in it yet.
            if ($user->email === null || (! $isNew && $user->email_verified_at === null)) {
                throw ValidationException::withMessages(['email' => __('users.no_confirmed_email')]);
            }

            $token = $this->issueToken->handle($user, $isNew ? TokenPurpose::Activation : TokenPurpose::PasswordReset, actorId: $this->me->id());

            $this->sessions->endAll($user->id);
            $this->mail->to($user->email, $user, $isNew ? AccountMessage::Activation : AccountMessage::PasswordReset, route('password.set', $token));
        });
    }
}
