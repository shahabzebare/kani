<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Modules\Users\Actions\AnonymiseAccount;
use Modules\Users\Actions\ChangeAccountStatus;
use Modules\Users\Actions\IssueTemporaryPassword;
use Modules\Users\Actions\SendPasswordLink;
use Modules\Users\Actions\TakeOverAccount;
use Modules\Users\Actions\UnlockAccount;
use Modules\Users\Data\ReasonData;
use Modules\Users\Enums\AccountAction;

/**
 * The buttons on an account's page.
 */
final readonly class AccountStatusController
{
    public function suspend(int $user, ReasonData $data, ChangeAccountStatus $changeStatus): RedirectResponse
    {
        $changeStatus->handle($user, AccountAction::Suspend, $data->reason);

        return $this->done($user, 'users.done.suspend');
    }

    public function restore(int $user, ChangeAccountStatus $changeStatus): RedirectResponse
    {
        $changeStatus->handle($user, AccountAction::Restore);

        return $this->done($user, 'users.done.restore');
    }

    public function archive(int $user, ChangeAccountStatus $changeStatus): RedirectResponse
    {
        $changeStatus->handle($user, AccountAction::Archive);

        return $this->done($user, 'users.done.archive');
    }

    public function anonymise(int $user, AnonymiseAccount $anonymiseAccount): RedirectResponse
    {
        $anonymiseAccount->handle($user);

        return $this->done($user, 'users.done.anonymise');
    }

    public function unlock(int $user, UnlockAccount $unlockAccount): RedirectResponse
    {
        $unlockAccount->handle($user);

        return $this->done($user, 'users.done.unlock');
    }

    public function takeOver(int $user, TakeOverAccount $takeOverAccount): RedirectResponse
    {
        $takeOverAccount->handle($user);

        return $this->done($user, 'users.done.take_over');
    }

    public function temporaryPassword(int $user, IssueTemporaryPassword $issuePassword): RedirectResponse
    {
        Inertia::flash('temporaryPassword', $issuePassword->handle($user));

        return to_route('admin.users.show', $user);
    }

    public function passwordLink(int $user, SendPasswordLink $sendLink): RedirectResponse
    {
        $sendLink->handle($user);

        return $this->done($user, 'users.link_sent');
    }

    private function done(int $user, string $text): RedirectResponse
    {
        Inertia::flash('toast', __($text));

        return to_route('admin.users.show', $user);
    }
}
