<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\AccountAction;
use Modules\Users\Enums\AccountMessage;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Events\PasswordChanged;
use Modules\Users\Models\AccountToken;
use Modules\Users\Services\AccountLocker;
use Modules\Users\Services\MailAccount;
use Modules\Users\Services\RoleStore;
use Modules\Users\Services\SessionRegistry;
use Modules\Users\Services\TemporaryPassword;

final readonly class IssueTemporaryPassword
{
    public function __construct(
        private CurrentUser $me,
        private AccountLocker $accounts,
        private TemporaryPassword $temporary,
        private SessionRegistry $sessions,
        private RoleStore $roles,
        private MailAccount $mail,
    ) {}

    /**
     * @return string the password, to show once
     */
    public function handle(int $userId): string
    {
        return DB::transaction(function () use ($userId): string {
            $user = $this->accounts->lock($userId, AccountAction::ResetPassword);
            $password = $this->temporary->generate();

            $user->update([...$this->temporary->columns($password), 'status' => AccountStatus::Active]);

            AccountToken::query()->open()->where('user_id', $user->id)->delete();
            $this->sessions->endAll($user->id);
            $this->roles->forget($user->id);
            $this->mail->verified($user, AccountMessage::PasswordChanged);

            event(new PasswordChanged($user->id, $this->me->id()));

            return $password;
        });
    }
}
