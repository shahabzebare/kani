<?php

declare(strict_types=1);

namespace Modules\Questions\Services;

use Modules\Questions\Data\UnitData;
use Modules\Questions\Enums\TextMatching;

/**
 * Reads numbers the way students type them, and compares them as exact decimals.
 */
final readonly class AnswerNumber
{
    private const int SCALE = 60;

    private const int LARGEST_EXPONENT = 40;

    public function __construct(private AnswerText $text) {}

    /**
     * The number in the first of these units, or null when it isn't a number in one of them. An answer without a unit
     * counts as the first one.
     *
     * @param  list<UnitData>  $units
     * @return numeric-string|null
     */
    public function read(string $answer, array $units = []): ?string
    {
        $answer = str_replace(["\u{2212}", ' '], ['-', ''], $this->text->normalise($answer, TextMatching::Standard, caseSensitive: true));
        $answer = (string) preg_replace('/(?:[x×*]10(?:\^|\*\*))(?=[+-]?\d)/u', 'e', $answer);

        if (preg_match('/^(?<number>[+-]?(?:\d+(?:\.\d*)?|\.\d+))(?:[eE](?<exponent>[+-]?\d{1,3}))?(?<unit>.*)$/u', $answer, $found) !== 1) {
            return null;
        }

        $exponent = (int) $found['exponent'];
        $multiplier = $this->multiplier($found['unit'], $units);

        if ($multiplier === null || abs($exponent) > self::LARGEST_EXPONENT || mb_strlen($found['number']) > self::LARGEST_EXPONENT) {
            return null;
        }

        $number = $this->decimal($found['number']);
        $shift = bcpow('10', (string) abs($exponent));
        $number = $exponent < 0 ? bcdiv($number, $shift, self::SCALE) : bcmul($number, $shift, self::SCALE);

        return bcdiv($number, $multiplier, self::SCALE);
    }

    /**
     * @param  numeric-string  $number
     */
    public function isWithin(string $number, string $target, string $tolerance): bool
    {
        $distance = bcsub($number, $this->decimal($target), self::SCALE);

        return bccomp($this->decimal(mb_ltrim($distance, '-')), $this->decimal($tolerance), self::SCALE) <= 0;
    }

    /**
     * @param  list<UnitData>  $units
     * @return numeric-string|null
     */
    private function multiplier(string $unit, array $units): ?string
    {
        if ($unit === '') {
            return '1';
        }

        foreach ($units as $known) {
            if (str_replace(' ', '', $known->unit) === $unit) {
                return $this->decimal($known->multiplier);
            }
        }

        return null;
    }

    /**
     * @return numeric-string
     */
    private function decimal(string $number): string
    {
        $number = mb_rtrim(mb_ltrim($number, '+'), '.');

        return is_numeric($number) ? $number : '0';
    }
}
