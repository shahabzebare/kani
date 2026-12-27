<?php

declare(strict_types=1);

namespace Modules\Core\Services;

use IntlChar;
use Modules\Core\Contracts\SearchText;
use Normalizer;

final readonly class FoldedSearchText implements SearchText
{
    private const array SAME_LETTERS = [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا',
        'ى' => 'ی', 'ي' => 'ی', 'ێ' => 'ی', 'ئ' => 'ی',
        'ك' => 'ک',
        'ة' => 'ه', 'ە' => 'ه', 'ھ' => 'ه',
        'ؤ' => 'و', 'ۆ' => 'و',
        'ڕ' => 'ر', 'ڵ' => 'ل', 'ڤ' => 'ف',
        'ء' => '',
        'ı' => 'i',
    ];

    public function fold(string $text): string
    {
        // Full-width and presentation forms become the plain letter.
        $folded = mb_strtolower((string) normalizer_normalize($text, Normalizer::FORM_KC));

        // The stretching line, the invisible joiners that some keyboards add, and the apostrophes of Sa'id.
        $folded = $this->replace('/[\x{0640}\x{200B}-\x{200F}\x{FEFF}\'’‘ʼʿʾ`]/u', '', $folded);

        // Kurdish writes ئاراس where Arabic writes آراس.
        $folded = $this->replace('/(?<![\p{L}\p{Mn}])ئ(?=\p{L})/u', '', $folded);

        // Kurdish writes the long vowel of نووری twice.
        $folded = $this->replace('/و{2,}/u', 'و', strtr($folded, self::SAME_LETTERS));

        $folded = $this->replace('/\p{Mn}/u', '', (string) normalizer_normalize($folded, Normalizer::FORM_D));

        $folded = (string) preg_replace_callback('/(?![0-9])\p{Nd}/u', fn (array $digit): string => (string) IntlChar::charDigitValue($digit[0]), $folded);

        return mb_trim($this->replace('/\s+/u', ' ', $folded));
    }

    public function words(string $text): array
    {
        return preg_split('/[\s\p{Pd}]+/u', $this->fold($text), flags: PREG_SPLIT_NO_EMPTY) ?: [];
    }

    private function replace(string $pattern, string $with, string $text): string
    {
        return (string) preg_replace($pattern, $with, $text);
    }
}
