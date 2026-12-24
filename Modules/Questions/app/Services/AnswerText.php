<?php

declare(strict_types=1);

namespace Modules\Questions\Services;

use Modules\Questions\Enums\TextMatching;
use Normalizer;

/**
 * Compares short answers across keyboards.
 *
 * Letters that are different letters in Kurdish are never made equal: ێ and ی, ۆ and و, ڕ and ر, ڵ and ل, ە and ه.
 * The steps and their test cases are in docs/specs/030-question-bank, section 5.2.
 */
final readonly class AnswerText
{
    /** Joiners and direction marks, the stretching line and vowel marks: none of them can be seen as a letter. */
    private const string INVISIBLE = '/[\x{200B}-\x{200F}\x{061C}\x{FEFF}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{0640}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u';

    private const array SAME = [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا',
        'ى' => 'ی', 'ي' => 'ی',
        'ك' => 'ک', 'ڪ' => 'ک',
        'ھ' => 'ه',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٫' => '.', '٬' => ',', '٪' => '%', '،' => ',', '؛' => ';', '؟' => '?',
    ];

    private const array LENIENT = ['ة' => 'ه', 'ؤ' => 'و', 'ئ' => 'ی', 'ء' => ''];

    public function normalise(string $text, TextMatching $matching, bool $caseSensitive = false): string
    {
        return mb_trim($this->fold($text, $matching, $caseSensitive));
    }

    /**
     * For question_versions.search_text and for what teachers type to search it.
     */
    public function forSearch(string $text): string
    {
        return $this->normalise($text, TextMatching::Standard);
    }

    /**
     * Whether an answer fits an accepted one, in which "*" stands for any text and "\*" for a star.
     *
     * It looks for the parts between the stars from left to right and never goes back, so no pattern can make it slow.
     */
    public function matches(string $accepted, string $answer, TextMatching $matching, bool $caseSensitive): bool
    {
        $answer = $this->normalise($answer, $matching, $caseSensitive);
        $parts = array_map(
            fn (string $part): string => $this->fold(str_replace('\*', '*', $part), $matching, $caseSensitive),
            preg_split('/(?<!\\\\)\*+/', mb_trim($accepted)) ?: [],
        );

        $first = array_shift($parts) ?? '';
        $last = array_pop($parts);

        if ($last === null) {
            return $answer === $first;
        }

        if (! str_starts_with($answer, $first) || ! str_ends_with($answer, $last) || mb_strlen($answer) < mb_strlen($first) + mb_strlen($last)) {
            return false;
        }

        $middle = mb_substr($answer, mb_strlen($first), mb_strlen($answer) - mb_strlen($first) - mb_strlen($last));

        foreach ($parts as $part) {
            $at = mb_strpos($middle, $part);

            if ($at === false) {
                return false;
            }

            $middle = mb_substr($middle, $at + mb_strlen($part));
        }

        return true;
    }

    private function fold(string $text, TextMatching $matching, bool $caseSensitive): string
    {
        $text = (string) normalizer_normalize($text, Normalizer::FORM_C);

        if ($matching !== TextMatching::None) {
            // The shapes PDF files use for Arabic letters.
            $text = (string) preg_replace_callback(
                '/[\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFC}]+/u',
                fn (array $found): string => (string) normalizer_normalize($found[0], Normalizer::FORM_KC),
                $text,
            );
            $text = strtr((string) preg_replace(self::INVISIBLE, '', $text), self::SAME);
            $text = (string) preg_replace('/[\s\x{00A0}\x{2009}\x{202F}]+/u', ' ', $text);
        }

        if ($matching === TextMatching::Lenient) {
            $text = strtr($text, self::LENIENT);
        }

        return $caseSensitive ? $text : mb_convert_case($text, MB_CASE_FOLD);
    }
}
