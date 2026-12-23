<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Users\Enums\AccountMessage;
use Modules\Users\Events\PasswordChanged;
use Modules\Users\Models\AccountToken;
use Modules\Users\Models\PasswordHistory;
use Modules\Users\Models\User;
use Modules\Users\Services\MailAccount;
use Modules\Users\Services\PasswordHasher;
use Modules\Users\Services\PasswordPolicy;
use Modules\Users\Services\SessionRegistry;
use SensitiveParameter;

/**
 * Gives a person the password they chose. It ends their other sessions, lifts a lock and closes open reset links.
 */
final readonly class SetPassword
{
    public function __construct(
        private PasswordPolicy $policy,
        private PasswordHasher $hasher,
        private SessionRegistry $sessions,
        private MailAccount $mail,
    ) {}

    /**
     * @param  string|null  $keepSession  the hash of the session to keep
     */
    public function handle(User $user, #[SensitiveParameter] string $password, ?string $keepSession = null): void
    {
        $this->policy->check($user, $password);

        DB::transaction(function () use ($user, $password, $keepSession): void {
            $this->remember($user);

            $user->update([
                'password' => $this->hasher->make($password),
                'password_changed_at' => now(),
                'must_change_password' => false,
                'temp_password_expires_at' => null,
                'locked_until' => null,
            ]);

            AccountToken::query()->open()->where('user_id', $user->id)->where('purpose', 'password_reset')->delete();
            $this->sessions->endAll($user->id, $keepSession);
        });

        $this->mail->verified($user, AccountMessage::PasswordChanged);

        event(new PasswordChanged($user->id, $user->id));
    }

    private function remember(User $user): void
    {
        $count = config()->integer('kani.accounts.password_history');

        if ($count === 0 || $user->password === null) {
            return;
        }

        PasswordHistory::query()->create(['user_id' => $user->id, 'hash' => $user->password]);
        PasswordHistory::query()
            ->where('user_id', $user->id)
            ->whereNotIn('id', PasswordHistory::query()->latestOf($user->id, $count)->select('id'))
            ->delete();
    }
}
