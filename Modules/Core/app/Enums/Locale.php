<?php

declare(strict_types=1);

namespace Modules\Core\Enums;

/**
 * The interface languages. The value is the id used in cookies, translation file names and the database.
 */
enum Locale: string
{
    case Badini = 'kmr-Arab';
    case Sorani = 'ckb';
    case Kurmanji = 'kmr';
    case Arabic = 'ar';
    case English = 'en';

    /**
     * Matches one browser language tag such as "ar-IQ" to a locale.
     *
     * Browsers rarely know "kmr", they send "ku". Kurdish written in Arabic script or used in Iraq is read as Badini.
     */
    public static function fromLanguageTag(string $tag): ?self
    {
        $parts = explode('-', mb_strtolower(str_replace('_', '-', $tag)));

        return match ($parts[0]) {
            'ar' => self::Arabic,
            'en' => self::English,
            'ckb' => self::Sorani,
            'ku', 'kmr' => array_intersect(['arab', 'iq'], $parts) === [] ? self::Kurmanji : self::Badini,
            default => null,
        };
    }

    /**
     * The BCP 47 tag for the HTML lang attribute, in the form browsers and screen readers understand.
     */
    public function htmlLang(): string
    {
        return match ($this) {
            self::Badini => 'ku-Arab',
            self::Kurmanji => 'ku-Latn',
            default => $this->value,
        };
    }

    /**
     * One name out of a set with one entry per language: this language, then the common language in the same script,
     * then whatever there is.
     *
     * @param  array<string, string>  $names
     */
    public function pick(array $names): string
    {
        $sameScript = $this->direction() === 'rtl' ? self::Arabic : self::English;

        return $names[$this->value] ?? $names[$sameScript->value] ?? array_first($names) ?? '';
    }

    public function direction(): string
    {
        return match ($this) {
            self::Badini, self::Sorani, self::Arabic => 'rtl',
            self::Kurmanji, self::English => 'ltr',
        };
    }
}
