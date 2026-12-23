<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Modules\Users\Data\EmailChangeData;
use Modules\Users\Enums\AccountMessage;
use Modules\Users\Enums\TokenPurpose;
use Modules\Users\Models\User;
use Modules\Users\Services\CurrentPassword;
use Modules\Users\Services\MailAccount;

/**
 * Sends a link to the new address. The old one stays until the link is opened. Also confirms the address on file.
 */
final readonly class RequestEmailChange
{
    private const int PER_HOUR = 5;

    public function __construct(
        private CurrentPassword $currentPassword,
        private IssueAccountToken $issueToken,
        private MailAccount $mail,
    ) {}

    public function handle(User $user, EmailChangeData $data): void
    {
        $this->currentPassword->confirm($user, $data->currentPassword);
        $email = $data->email;

        if (User::query()->hasEmail($email)->whereKeyNot($user->id)->exists()) {
            throw ValidationException::withMessages(['email' => __('users.taken.email')]);
        }

        $sent = RateLimiter::attempt("email-change:{$user->id}", self::PER_HOUR, function () use ($user, $email): void {
            $token = $this->issueToken->handle($user, TokenPurpose::EmailChange, $email);

            $this->mail->to($email, $user, AccountMessage::EmailChange, route('email.confirm', $token));
        }, 3600);

        throw_if($sent === false, ValidationException::withMessages(['email' => __('users.too_many_attempts', ['minutes' => 60])]));
    }
}
