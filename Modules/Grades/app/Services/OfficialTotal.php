<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use BcMath\Number;
use Modules\Grades\Enums\RoundingMode;
use Modules\Grades\Models\LetterBand;
use RoundingMode as Rounding;

/**
 * Turns a final value into the official percentage, letter and pass of the course.
 */
final readonly class OfficialTotal
{
    /** A third three times is 0.99… with any number of places. Rounding here first makes it 1 again. */
    private const int NOISE = 12;

    /** The database keeps four places. */
    private const int STORED = 4;

    public function percent(GradebookOutline $outline, Number $final): Number
    {
        $percent = ($final * 100)->round(self::NOISE);
        $places = $outline->scheme->rounding_decimals;

        return match ($outline->scheme->rounding_mode) {
            RoundingMode::HalfUp => $percent->round($places, Rounding::HalfAwayFromZero),
            RoundingMode::HalfEven => $percent->round($places, Rounding::HalfEven),
            RoundingMode::Floor => $percent->round($places, Rounding::TowardsZero),
            // Without rounding, 49.99999 must not become a pass on its way into the database.
            RoundingMode::None => $percent->round(self::STORED, Rounding::TowardsZero),
        };
    }

    public function band(GradebookOutline $outline, Number $percent): ?LetterBand
    {
        // Bands come highest first.
        return $outline->scheme->bands->first(fn (LetterBand $band): bool => $percent >= Decimal::of($band->min_percent));
    }

    /**
     * Null when the course has no pass mark.
     */
    public function isPass(GradebookOutline $outline, Number $percent): ?bool
    {
        $limit = $outline->gradebook->pass_percent;

        return $limit === null ? null : $percent >= Decimal::of($limit);
    }
}
