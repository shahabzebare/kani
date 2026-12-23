<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

/**
 * Reads numbers the way people here type them: with Western, Arabic or Persian digits, and "." or "٫".
 */
final readonly class WesternNumber
{
    private const array DIGITS = [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٫' => '.',
    ];

    /**
     * The same fields with Western digits, for a form to check. Anything that is not text stays as it is.
     *
     * @param  array<string, mixed>  $properties
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    public static function inFields(array $properties, array $fields): array
    {
        foreach ($fields as $field) {
            if (is_string($properties[$field] ?? null)) {
                $properties[$field] = self::western($properties[$field]);
            }
        }

        return $properties;
    }

    public static function western(string $text): string
    {
        return strtr(mb_trim($text), self::DIGITS);
    }

    /**
     * A mark with at most three decimals. Null when the text is something else, such as "1,5".
     *
     * @return numeric-string|null
     */
    public function mark(string $text): ?string
    {
        $western = self::western($text);

        return is_numeric($western) && preg_match('/^\d{1,4}(\.\d{1,3})?$/', $western) === 1 ? $western : null;
    }
}
