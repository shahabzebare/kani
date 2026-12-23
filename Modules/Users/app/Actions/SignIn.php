<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Modules\Users\Data\SignInData;
use Modules\Users\Enums\AccountMessage;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Events\AccountLocked;
use Modules\Users\Models\User;
use Modules\Users\Services\MailAccount;
use Modules\Users\Services\NormaliseText;
use Modules\Users\Services\PasswordHasher;

/**
 * Signs in with a username, student number, staff number or email.
 *
 * Every failure looks the same, so nobody can find out which accounts exist. Costs three queries.
 */
final readonly class SignIn
{
    private const int TRIES_PER_MINUTE = 5;

    public function __construct(
        private NormaliseText $normalise,
        private PasswordHasher $hasher,
        private StartUserSession $startSession,
        private MailAccount $mail,
    ) {}

    public function handle(SignInData $data, Request $request): void
    {
        $identifier = $this->normalise->identifier($data->identifier);
        $throttle = 'sign-in:'.hash('sha256', "{$identifier}|{$request->ip()}");

        if (RateLimiter::tooManyAttempts($throttle, self::TRIES_PER_MINUTE)) {
            $this->refuse(RateLimiter::availableIn($throttle));
        }

        $user = User::query()->findByIdentifier($identifier);
        $failures = 'sign-in-failures:'.($user->id ?? hash('sha256', $identifier));
        $threshold = config()->integer('kani.accounts.lockout_threshold');

        if ($user?->locked_until?->isFuture() === true) {
            $this->refuse((int) now()->diffInSeconds($user->locked_until));
        }

        // Only an unknown identifier gets here with a full count. It must look locked too.
        if ($threshold > 0 && RateLimiter::tooManyAttempts($failures, $threshold)) {
            $this->refuse(RateLimiter::availableIn($failures));
        }

        if (! $this->hasher->check($data->password, $user?->password) || ! $user instanceof User || ! $this->maySignIn($user)) {
            RateLimiter::hit($throttle);
            $this->countFailure($user, $failures, $threshold);

            throw ValidationException::withMessages(['identifier' => __('users.sign_in_failed')]);
        }

        RateLimiter::clear($throttle);
        RateLimiter::clear($failures);

        if ($this->hasher->isOutdated((string) $user->password)) {
            $user->fill(['password' => $this->hasher->make($data->password)]);
        }

        $this->startSession->handle($user, $request);
    }

    private function maySignIn(User $user): bool
    {
        return $user->status === AccountStatus::Active
            && $user->temp_password_expires_at?->isPast() !== true;
    }

    private function countFailure(?User $user, string $key, int $threshold): void
    {
        if ($threshold === 0 || $user?->lockout_exempt === true) {
            return;
        }

        $count = RateLimiter::hit($key, config()->integer('kani.accounts.lockout_window') * 60);

        if ($count >= $threshold && $user instanceof User) {
            RateLimiter::clear($key);
            $this->lock($user, now()->addMinutes(config()->integer('kani.accounts.lockout_duration')));
        }
    }

    private function lock(User $user, CarbonImmutable $until): void
    {
        $user->update(['locked_until' => $until]);
        $this->mail->verified($user, AccountMessage::AccountLocked, route('password.request'));

        event(new AccountLocked($user->id, $until));
    }

    private function refuse(int $seconds): never
    {
        throw ValidationException::withMessages([
            'identifier' => __('users.too_many_attempts', ['minutes' => max(1, (int) ceil($seconds / 60))]),
        ]);
    }
}
