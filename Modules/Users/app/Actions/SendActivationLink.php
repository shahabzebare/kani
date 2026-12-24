<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Users\Enums\AccountMessage;
use Modules\Users\Enums\LinkState;
use Modules\Users\Enums\TokenPurpose;
use Modules\Users\Models\ActivationPerson;
use Modules\Users\Models\ActivationRun;
use Modules\Users\Models\User;
use Modules\Users\Services\MailAccount;
use Symfony\Component\Mailer\Exception\ExceptionInterface as MailerException;
use Symfony\Component\Mime\Exception\ExceptionInterface as AddressException;

/**
 * Sends one person of a run their activation link.
 *
 * The email leaves inside the transaction. If the worker dies in between, the person may get a second email, and the
 * link in that one works.
 */
final readonly class SendActivationLink
{
    public function __construct(
        private IssueAccountToken $issueToken,
        private MailAccount $mail,
    ) {}

    public function handle(int $runId, int $userId): void
    {
        try {
            DB::transaction(function () use ($runId, $userId): void {
                // Another worker that has this person right now does the work.
                $person = ActivationPerson::query()->ofRun($runId)->where('user_id', $userId)
                    ->where('link_state', LinkState::Waiting)->lock('for update skip locked')->first();

                $person?->update(['link_state' => $this->send($person)]);
            });
        } catch (MailerException|AddressException $exception) {
            report($exception);
            ActivationPerson::query()->ofRun($runId)->where('user_id', $userId)->update(['link_state' => LinkState::Failed]);
        }
    }

    private function send(ActivationPerson $person): LinkState
    {
        $run = ActivationRun::query()->findOrFail($person->run_id);
        $waiting = User::query()->whereKey($person->user_id)->awaitingActivation()->whereNotNull('email');

        if (! $run->replaces_codes) {
            $waiting->withoutUsableActivation();
        }

        $user = $waiting->lockForUpdate()->first();

        if (! $user instanceof User) {
            return LinkState::Skipped;
        }

        $token = $this->issueToken->handle($user, TokenPurpose::Activation, actorId: $run->created_by);
        $this->mail->now((string) $user->email, $user, AccountMessage::Activation, route('password.set', $token));

        return LinkState::Sent;
    }
}
