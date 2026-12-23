<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Illuminate\Validation\ValidationException;
use Modules\Users\Models\PasswordHistory;
use Modules\Users\Models\User;
use SensitiveParameter;

/**
 * Length and "not a well-known password" instead of required capitals and symbols: Kurdish and Arabic letters have no
 * capitals, and such rules do little against guessing.
 */
final readonly class PasswordPolicy
{
    private const int MAX_LENGTH = 128;

    public function __construct(
        private NormaliseText $normalise,
        private PasswordHasher $hasher,
    ) {}

    public function check(User $user, #[SensitiveParameter] string $password): void
    {
        $password = $this->normalise->password($password);
        $minimum = config()->integer('kani.accounts.password_min_length');

        $problem = match (true) {
            mb_strlen($password) < $minimum => __('users.password_too_short', ['min' => $minimum]),
            mb_strlen($password) > self::MAX_LENGTH => __('users.password_too_long', ['max' => self::MAX_LENGTH]),
            $this->isPersonal($user, $password) => __('users.password_personal'),
            $this->isCommon($password) => __('users.password_common'),
            $this->hasher->check($password, $user->password ?? '') => __('users.password_same'),
            $this->wasUsed($user, $password) => __('users.password_used'),
            default => null,
        };

        throw_if($problem !== null, ValidationException::withMessages(['password' => $problem]));
    }

    private function isPersonal(User $user, string $password): bool
    {
        $own = [
            $user->username,
            $user->student_number,
            $user->staff_number,
            mb_strstr((string) $user->email, '@', before_needle: true),
            mb_ltrim((string) $user->phone, '+'),
        ];

        return array_any($own, fn (string|false|null $value): bool => is_string($value) && mb_strtolower($value) === mb_strtolower($password));
    }

    private function isCommon(string $password): bool
    {
        $list = (string) file_get_contents(__DIR__.'/../../resources/common-passwords.txt');

        return str_contains("\n{$list}", "\n".mb_strtolower($password)."\n");
    }

    private function wasUsed(User $user, string $password): bool
    {
        $count = config()->integer('kani.accounts.password_history');

        return $count > 0 && PasswordHistory::query()->latestOf($user->id, $count)->get()
            ->contains(fn (PasswordHistory $old): bool => $this->hasher->check($password, $old->hash));
    }
}
