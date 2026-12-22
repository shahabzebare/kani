<?php

declare(strict_types=1);

use Modules\Core\Enums\Locale;

/**
 * @return array<string, string>
 */
function translations(string $directory, Locale $locale): array
{
    $file = "{$directory}/{$locale->value}.json";

    return is_file($file) ? json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR) : [];
}

it('translates every text into every language', function (string $directory): void {
    $english = translations($directory, Locale::English);

    expect($english)->not->toBeEmpty();

    foreach (Locale::cases() as $locale) {
        $translated = translations($directory, $locale);

        expect(array_diff_key($english, $translated))->toBe([], "{$locale->value} is missing texts")
            ->and(array_diff_key($translated, $english))->toBe([], "{$locale->value} has texts English lacks")
            ->and(array_filter($translated, fn (string $text): bool => mb_trim($text) === ''))->toBe([], "{$locale->value} has empty texts");

        foreach ($translated as $key => $text) {
            expect(placeholders($text))->toBe(placeholders($english[$key]), "{$locale->value}: {$key} has other placeholders");
        }
    }
})->with(fn (): array => glob(dirname(__DIR__, 2).'/{lang,Modules/*/lang}', GLOB_BRACE | GLOB_ONLYDIR) ?: []);

/**
 * @return list<string>
 */
function placeholders(string $text): array
{
    preg_match_all('/:[a-z_]+/i', $text, $matches);

    // Languages have different numbers of plural forms, so the same placeholder may repeat.
    $names = array_unique($matches[0]);
    sort($names);

    return $names;
}
