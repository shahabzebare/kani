<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Random\Randomizer;
use SensitiveParameter;

/**
 * The code on a paper slip: 16 digits in groups of four, like the code of a phone card. Digits can be typed on every
 * keyboard, Kurdish and Arabic ones included.
 *
 * Only a hash is stored. It is made with the key of the application, because a copy of the database alone would let
 * somebody try all codes of 16 digits. That also makes it fast, so thousands of codes take no queue.
 */
final readonly class ActivationCode
{
    private const int LENGTH = 16;

    public function __construct(private NormaliseText $normalise) {}

    public function generate(): string
    {
        return new Randomizer()->getBytesFromString('0123456789', self::LENGTH);
    }

    public function format(#[SensitiveParameter] string $code): string
    {
        return implode(' ', mb_str_split($code, 4));
    }

    /**
     * The hash of a code as somebody typed it, with any spaces and digits. Null when it can't be a code.
     */
    public function hash(#[SensitiveParameter] string $typed): ?string
    {
        $code = (string) preg_replace('/[^0-9]/', '', $this->normalise->westernDigits($typed));

        return mb_strlen($code) === self::LENGTH
            ? '\x'.hash_hmac('sha256', "activation:{$code}", config()->string('app.key'))
            : null;
    }
}
