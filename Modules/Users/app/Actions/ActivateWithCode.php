<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Modules\Users\Data\ActivationCodeData;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Models\AccountToken;
use Modules\Users\Models\User;
use Modules\Users\Services\ActivationCode;
use Modules\Users\Services\RoleStore;

/**
 * Activates a new account with the code from a paper slip, then signs the person in.
 *
 * Unlike a link from an email, a slip says nothing about the address on the account, so that stays unconfirmed.
 */
final readonly class ActivateWithCode
{
    /**
     * Wrong codes from one address. High, because a whole campus can share one. With 16 digits it still takes longer
     * than a code lives to guess one.
     */
    private const int TRIES_PER_MINUTE = 100;

    public function __construct(
        private ActivationCode $codes,
        private SetPassword $setPassword,
        private StartUserSession $startSession,
        private RoleStore $roles,
    ) {}

    public function handle(ActivationCodeData $data, Request $request): void
    {
        $throttle = 'activate:'.hash('sha256', (string) $request->ip());

        if (RateLimiter::tooManyAttempts($throttle, self::TRIES_PER_MINUTE)) {
            throw ValidationException::withMessages(['code' => __('users.too_many_attempts', ['minutes' => 1])]);
        }

        $user = DB::transaction(function () use ($data): ?User {
            $hash = $this->codes->hash($data->code);
            $token = $hash === null ? null : AccountToken::query()->lockForUpdate()->findUsableHash($hash);
            $user = $token === null ? null : User::query()->lockForUpdate()->find($token->user_id);

            if ($token === null || $user?->status !== AccountStatus::Pending) {
                return null;
            }

            $token->update(['used_at' => now()]);
            $user->fill(['status' => AccountStatus::Active]);
            $this->setPassword->handle($user, $data->password);
            $this->roles->forget($user->id);

            return $user;
        });

        if ($user === null) {
            RateLimiter::hit($throttle);

            throw ValidationException::withMessages(['code' => __('users.activation.code_wrong')]);
        }

        $this->startSession->handle($user, $request);
    }
}
