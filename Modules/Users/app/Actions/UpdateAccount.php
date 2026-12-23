<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Data\AccountFormData;
use Modules\Users\Enums\AccountAction;
use Modules\Users\Enums\AccountMessage;
use Modules\Users\Enums\AccountSource;
use Modules\Users\Events\AccountUpdated;
use Modules\Users\Models\AccountToken;
use Modules\Users\Models\User;
use Modules\Users\Queries\UserQuery;
use Modules\Users\Services\AccountColumns;
use Modules\Users\Services\AccountLocker;
use Modules\Users\Services\BuildSearchText;
use Modules\Users\Services\MailAccount;

final readonly class UpdateAccount
{
    /** The student system sends these again every night, so a change here would be lost. */
    private const array FROM_STUDENT_SYSTEM = [...UserQuery::NAME_COLUMNS, 'student_number', 'staff_number', 'home_org_unit_id'];

    public function __construct(
        private CurrentUser $me,
        private AccountLocker $accounts,
        private AccountColumns $columns,
        private BuildSearchText $searchText,
        private MailAccount $mail,
    ) {}

    public function handle(int $userId, AccountFormData $data): void
    {
        DB::transaction(function () use ($userId, $data): void {
            $user = $this->accounts->lock($userId, AccountAction::Edit);
            $columns = $this->columns->from($data, $user);

            if ($user->managed_by === AccountSource::Sis) {
                $columns = array_diff_key($columns, array_flip(self::FROM_STUDENT_SYSTEM));
            }

            $user->fill($columns);
            $user->fill(['name_search' => $this->searchText->of($user)]);

            if ($user->isDirty('email')) {
                $this->replaceEmail($user);
            }

            if ($user->isDirty('phone')) {
                $user->fill(['phone_verified_at' => null]);
            }

            $changes = $this->changes($user);
            $user->save();

            if ($changes !== []) {
                event(new AccountUpdated($user->id, $this->me->id(), $changes));
            }
        });
    }

    /**
     * Links on their way to the old address stop working, and the person hears about it there.
     */
    private function replaceEmail(User $user): void
    {
        AccountToken::query()->open()->where('user_id', $user->id)->delete();

        $this->mail->verified(User::query()->findOrFail($user->id), AccountMessage::EmailChanged);

        $user->fill(['email_verified_at' => null]);
    }

    /**
     * @return array<string, array{mixed, mixed}>
     */
    private function changes(User $user): array
    {
        $changes = [];

        foreach ($user->getDirty() as $column => $value) {
            if (! in_array($column, ['name_search', 'email_verified_at', 'phone_verified_at'], true)) {
                $changes[$column] = [$user->getRawOriginal($column), $value];
            }
        }

        return $changes;
    }
}
