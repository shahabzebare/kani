<?php

declare(strict_types=1);

namespace Modules\Questions\Import;

use Modules\Questions\Services\AnswerNumber;

/**
 * Reads the numbers of a file, also with Arabic digits. What isn't a number stays as it is, so that the rules of the
 * question type refuse it and the teacher sees why.
 */
final readonly class SourceNumber
{
    private const int DECIMALS = 30;

    public function __construct(private AnswerNumber $numbers) {}

    public function decimal(string $text): string
    {
        $number = $this->numbers->read($text);

        if ($number === null) {
            return mb_trim($text);
        }

        [$whole, $decimals] = [...explode('.', $number), ''];
        $decimals = mb_rtrim(mb_substr($decimals, 0, self::DECIMALS), '0');

        return $decimals === '' ? $whole : "{$whole}.{$decimals}";
    }

    /**
     * A share of the mark from a percentage.
     */
    public function share(string $percent): float|string
    {
        $number = $this->decimal($percent);

        return is_numeric($number) ? round((float) $number / 100, 7) : $number;
    }
}
