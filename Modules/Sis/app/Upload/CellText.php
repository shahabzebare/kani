<?php

declare(strict_types=1);

namespace Modules\Sis\Upload;

use IntlChar;

/**
 * Cleans what Excel and people leave in the cells of a CSV file.
 */
final readonly class CellText
{
    /** Marks that switch the direction of text. Copied from Word and web pages, nobody sees them. */
    private const string MARKS = '/[\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u';

    public function clean(string $cell): string
    {
        $text = mb_trim((string) preg_replace(self::MARKS, '', $cell));

        // ="0012" and '0012 are ways to make Excel keep the zeros. Our own lists use the second one too.
        if (preg_match('/^="(.*)"$/su', $text, $formula) === 1) {
            return mb_trim($formula[1]);
        }

        return (string) preg_replace("/^'(?=[=+\\-@\\d\\x{FF1D}\\x{FF0B}\\x{FF0D}\\x{FF20}])/u", '', $text);
    }

    /**
     * A number as it was before Excel or another program made it a decimal or grouped its digits.
     */
    public function number(string $text): string
    {
        $number = (string) preg_replace_callback('/\p{Nd}/u', fn (array $digit): string => (string) IntlChar::charDigitValue($digit[0]), $text);

        return match (1) {
            preg_match('/^(\d+)[.,]0+$/D', $number, $whole) => $whole[1],
            preg_match('/^\d{1,3}(?:([,\x{66C}\x{A0} ])\d{3})(?:\1\d{3})*$/Du', $number), preg_match('/^\d[\d ]*$/D', $number) => (string) preg_replace('/\D/u', '', $number),
            default => $number,
        };
    }

    /**
     * "2.0241E+11". The digits at the end are gone for good.
     */
    public function isCut(string $number): bool
    {
        return preg_match('/^\d(?:[.,]\d+)?E\+?\d+$/Di', $number) === 1;
    }

    public function pad(string $number, ?int $digits): string
    {
        return $digits !== null && preg_match('/^\d+$/D', $number) === 1 ? mb_str_pad($number, $digits, '0', STR_PAD_LEFT) : $number;
    }
}
