<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Users\Data\ForgottenPasswordData;
use Modules\Users\Enums\AccountMessage;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\TokenPurpose;
use Modules\Users\Models\User;
use Modules\Users\Services\MailAccount;
use Modules\Users\Services\NormaliseText;

/**
 * Sends a reset link if the account exists and has a confirmed email. The visitor is never told which.
 */
final readonly class RequestPasswordReset
{
    private const int PER_ACCOUNT = 3;

    private const int PER_ADDRESS = 10;

    public function __construct(
        private NormaliseText $normalise,
        private IssueAccountToken $issueToken,
        private MailAccount $mail,
    ) {}

    public function handle(ForgottenPasswordData $data, Request $request): void
    {
        if (! RateLimiter::attempt("password-reset-ip:{$request->ip()}", self::PER_ADDRESS, fn (): bool => true, 3600)) {
            return;
        }

        $user = User::query()->findByIdentifier($this->normalise->identifier($data->identifier));

        if ($user?->status !== AccountStatus::Active || $user->email_verified_at === null) {
            return;
        }

        RateLimiter::attempt("password-reset:{$user->id}", self::PER_ACCOUNT, function () use ($user): void {
            $token = $this->issueToken->handle($user, TokenPurpose::PasswordReset);

            $this->mail->verified($user, AccountMessage::PasswordReset, route('password.set', $token));
        }, 3600);
    }
}
