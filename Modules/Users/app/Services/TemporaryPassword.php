<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Carbon\CarbonImmutable;
use Random\Randomizer;

/**
 * A password that staff read out or print. It works for a week and has to be changed on first use.
 */
final readonly class TemporaryPassword
{
    private const int DAYS = 7;

    private const int LENGTH = 10;

    /** Without the characters people mix up on paper: 0 O o 1 l I i. */
    private const string ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';

    public function __construct(private PasswordHasher $hasher) {}

    public function generate(): string
    {
        return new Randomizer()->getBytesFromString(self::ALPHABET, self::LENGTH);
    }

    /**
     * The columns that make $password the temporary password of an account.
     *
     * @return array{password: string, password_changed_at: CarbonImmutable, must_change_password: true, temp_password_expires_at: CarbonImmutable, locked_until: null}
     */
    public function columns(string $password): array
    {
        return [
            'password' => $this->hasher->make($password),
            'password_changed_at' => now(),
            'must_change_password' => true,
            'temp_password_expires_at' => now()->addDays(self::DAYS),
            'locked_until' => null,
        ];
    }
}
