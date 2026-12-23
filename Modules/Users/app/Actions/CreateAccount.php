<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Data\AccountFormData;
use Modules\Users\Data\NewAccountData;
use Modules\Users\Enums\Ability;
use Modules\Users\Enums\AccountMessage;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\TokenPurpose;
use Modules\Users\Events\AccountCreated;
use Modules\Users\Models\User;
use Modules\Users\Services\AccountColumns;
use Modules\Users\Services\MailAccount;
use Modules\Users\Services\TemporaryPassword;

final readonly class CreateAccount
{
    public function __construct(
        private CurrentUser $me,
        private AccountColumns $columns,
        private TemporaryPassword $temporary,
        private IssueAccountToken $issueToken,
        private MailAccount $mail,
    ) {}

    public function handle(AccountFormData $data): NewAccountData
    {
        throw_if($this->me->reach(Ability::ManageUsers)->isNowhere(), AuthorizationException::class);
        throw_if($data->sendsLink && $data->email === null, ValidationException::withMessages(['email' => __('users.email_needed')]));

        $columns = [...$this->columns->from($data), 'created_by' => $this->me->id()];

        return DB::transaction(fn (): NewAccountData => $data->sendsLink
            ? $this->createWithLink($columns)
            : $this->createWithPassword($columns));
    }

    /**
     * @param  array<string, mixed>  $columns
     */
    private function createWithLink(array $columns): NewAccountData
    {
        $user = $this->create([...$columns, 'status' => AccountStatus::Pending]);
        $token = $this->issueToken->handle($user, TokenPurpose::Activation, actorId: $this->me->id());

        $this->mail->to((string) $user->email, $user, AccountMessage::Activation, route('password.set', $token));

        return new NewAccountData($user->id, null);
    }

    /**
     * @param  array<string, mixed>  $columns
     */
    private function createWithPassword(array $columns): NewAccountData
    {
        $password = $this->temporary->generate();
        $user = $this->create([...$columns, ...$this->temporary->columns($password), 'status' => AccountStatus::Active]);

        return new NewAccountData($user->id, $password);
    }

    /**
     * @param  array<string, mixed>  $columns
     */
    private function create(array $columns): User
    {
        $user = User::query()->create($columns)->refresh();

        event(new AccountCreated($user->id, $this->me->id()));

        return $user;
    }
}
