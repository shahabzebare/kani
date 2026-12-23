<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Grades\Models\GradeResult;
use Modules\Grades\Models\LetterBand;

/**
 * Totals as people read them.
 */
final readonly class Percent
{
    public function __construct(private CategoryTree $names) {}

    /**
     * A stored fraction such as "0.86400000" as "86.4".
     */
    public function of(?string $fraction): ?string
    {
        return $fraction === null ? null : Decimal::short(Decimal::text(Decimal::of($fraction)->mul(100), 2));
    }

    /**
     * The letter of a course total in the reader's language.
     */
    public function letter(GradebookOutline $outline, ?GradeResult $total): ?string
    {
        $band = $outline->band($total?->letter_band_id);

        return $band instanceof LetterBand ? $this->names->pick($band->label) : null;
    }
}
