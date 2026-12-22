<?php

declare(strict_types=1);

use Modules\Core\Enums\Locale;

it('matches browser language tags', function (string $tag, ?Locale $locale): void {
    expect(Locale::fromLanguageTag($tag))->toBe($locale);
})->with([
    ['ar', Locale::Arabic],
    ['ar-IQ', Locale::Arabic],
    ['ar_IQ', Locale::Arabic],
    ['en-US', Locale::English],
    ['ckb', Locale::Sorani],
    ['ckb-IQ', Locale::Sorani],
    ['ku', Locale::Kurmanji],
    ['ku-TR', Locale::Kurmanji],
    ['ku-Arab', Locale::Badini],
    ['ku-IQ', Locale::Badini],
    ['kmr-Arab', Locale::Badini],
    ['fr', null],
]);

it('knows the HTML language and direction', function (Locale $locale, string $lang, string $direction): void {
    expect($locale->htmlLang())->toBe($lang)
        ->and($locale->direction())->toBe($direction);
})->with([
    [Locale::Badini, 'ku-Arab', 'rtl'],
    [Locale::Sorani, 'ckb', 'rtl'],
    [Locale::Kurmanji, 'ku-Latn', 'ltr'],
    [Locale::Arabic, 'ar', 'rtl'],
    [Locale::English, 'en', 'ltr'],
]);
