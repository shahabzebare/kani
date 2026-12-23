<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Normalizer;

/**
 * Makes text typed on Kurdish, Arabic and English keyboards comparable.
 */
final readonly class NormaliseText
{
    private const array DIGITS = [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ];

    private const array SAME_LETTERS = [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا',
        'ى' => 'ی', 'ي' => 'ی',
        'ك' => 'ک',
        'ة' => 'ه', 'ە' => 'ه', 'ھ' => 'ه',
    ];

    /**
     * One line of text as it should be stored: composed letters, single spaces, no spaces around it.
     */
    public function clean(string $text): string
    {
        $composed = normalizer_normalize($text, Normalizer::FORM_C);

        return mb_trim((string) preg_replace('/\s+/u', ' ', (string) $composed));
    }

    public function westernDigits(string $text): string
    {
        return strtr($text, self::DIGITS);
    }

    /**
     * A username, number or email as typed into the sign-in form.
     */
    public function identifier(string $text): string
    {
        return mb_strtolower($this->westernDigits($this->compatible(mb_trim($text))));
    }

    /**
     * Passwords keep their case and spaces. Only the ways to type the same character are made equal.
     */
    public function password(string $text): string
    {
        return $this->westernDigits($this->compatible($text));
    }

    /**
     * For users.name_search and for what people type to search it. Never shown to anyone.
     */
    public function forSearch(string $text): string
    {
        // Vowel marks, the stretching line and the invisible joiners that some keyboards add.
        $bare = (string) preg_replace('/[\x{0640}\x{064B}-\x{0652}\x{0670}\x{200B}-\x{200F}\x{FEFF}]/u', '', $this->compatible($text));

        return mb_strtolower($this->clean(strtr($this->westernDigits($bare), self::SAME_LETTERS)));
    }

    /**
     * Folds the full-width and presentation forms of a letter into the plain one.
     */
    private function compatible(string $text): string
    {
        return (string) normalizer_normalize($text, Normalizer::FORM_KC);
    }
}
