<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Illuminate\Contracts\Hashing\Hasher;
use SensitiveParameter;

/**
 * Makes and checks password hashes. Also reads the two kinds Moodle makes, so imported people keep their password.
 */
final readonly class PasswordHasher
{
    public function __construct(
        private Hasher $hasher,
        private NormaliseText $normalise,
    ) {}

    public function make(#[SensitiveParameter] string $password): string
    {
        return $this->hasher->make($this->normalise->password($password));
    }

    /**
     * Without a hash it does the same amount of work, so the response time does not show that an account is missing.
     */
    public function check(#[SensitiveParameter] string $password, ?string $hash): bool
    {
        if ($hash === null) {
            $this->make($password);

            return false;
        }

        $normalised = $this->normalise->password($password);

        // Moodle hashed the password exactly as it was typed.
        return password_verify($normalised, $hash) || ($normalised !== $password && password_verify($password, $hash));
    }

    public function isOutdated(string $hash): bool
    {
        return $this->hasher->needsRehash($hash);
    }
}
