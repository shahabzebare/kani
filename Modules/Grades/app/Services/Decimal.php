<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use BcMath\Number;
use InvalidArgumentException;
use RoundingMode;

/**
 * Exact decimals. Marks are never floats: 0.1 + 0.2 must be 0.3 when a pass depends on it.
 */
final readonly class Decimal
{
    /** Enough places for a third of a third, before rounding for storage. */
    public const int SCALE = 20;

    public static function of(string|int $value): Number
    {
        return is_numeric($value) ? new Number($value) : throw new InvalidArgumentException("[{$value}] is not a number.");
    }

    public static function divide(Number $value, Number $by): Number
    {
        return $value->div($by, self::SCALE);
    }

    /**
     * Rounded half up, always with this many places: "7.50".
     *
     * @return numeric-string
     */
    public static function text(Number $value, int $places): string
    {
        return bcadd((string) $value->round($places, RoundingMode::HalfAwayFromZero), '0', $places);
    }

    /**
     * Without zeros at the end: "7.5".
     */
    public static function short(string $value): string
    {
        return str_contains($value, '.') ? mb_rtrim(mb_rtrim($value, '0'), '.') : $value;
    }
}
