<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Modules\Users\Models\User;
use SensitiveParameter;

/**
 * Asks a signed-in person for their password again before a change that could lock them out of their account.
 */
final readonly class CurrentPassword
{
    private const int TRIES_PER_MINUTE = 5;

    public function __construct(private PasswordHasher $hasher) {}

    public function confirm(User $user, #[SensitiveParameter] string $password): void
    {
        $key = "current-password:{$user->id}";

        if (RateLimiter::tooManyAttempts($key, self::TRIES_PER_MINUTE)) {
            throw ValidationException::withMessages(['currentPassword' => __('users.too_many_attempts', ['minutes' => 1])]);
        }

        if (! $this->hasher->check($password, $user->password)) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages(['currentPassword' => __('users.current_password_wrong')]);
        }

        RateLimiter::clear($key);
    }
}
