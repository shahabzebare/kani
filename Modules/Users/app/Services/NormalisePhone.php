<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Illuminate\Validation\ValidationException;

/**
 * Stores every phone number in the international form, "+9647501234567".
 */
final readonly class NormalisePhone
{
    private const string IRAQ = '+964';

    public function __construct(private NormaliseText $normalise) {}

    /**
     * Understands "0750 123 4567", "750 123 4567" and "00964 750 123 4567".
     */
    public function normalise(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = (string) preg_replace('/[^\d+]/', '', $this->normalise->westernDigits($phone));

        $international = match (true) {
            str_starts_with($digits, '+') => $digits,
            str_starts_with($digits, '00') => '+'.mb_substr($digits, 2),
            str_starts_with($digits, '0') => self::IRAQ.mb_substr($digits, 1),
            str_starts_with($digits, '964') => "+{$digits}",
            default => self::IRAQ.$digits,
        };

        throw_unless(
            preg_match('/^\+[1-9]\d{7,14}$/', $international) === 1,
            ValidationException::withMessages(['phone' => __('users.phone_invalid')]),
        );

        return $international;
    }
}
