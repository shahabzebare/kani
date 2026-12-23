<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Illuminate\Validation\ValidationException;

/**
 * Reads a grade as people type it: "17.5", "17,5" or "١٧٫٥".
 */
final readonly class ReadPoints
{
    private const array WESTERN = [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٫' => '.', ',' => '.', '،' => '.',
    ];

    /**
     * @return float|null null for an empty box, which means "not graded"
     *
     * @throws ValidationException
     */
    public function read(?string $typed, ?float $maxPoints): ?float
    {
        $text = strtr(mb_trim($typed ?? ''), self::WESTERN);

        if ($text === '') {
            return null;
        }

        if ($maxPoints === null || preg_match('/^\d{1,4}(\.\d{0,2})?$/', $text) !== 1 || (float) $text > $maxPoints) {
            throw ValidationException::withMessages(['points' => $maxPoints === null
                ? __('assignments.points.ungraded')
                : __('assignments.points.range', ['max' => (string) $maxPoints])]);
        }

        return (float) $text;
    }
}
