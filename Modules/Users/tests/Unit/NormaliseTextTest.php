<?php

declare(strict_types=1);

use Modules\Users\Services\NormaliseText;

it('makes search text comparable', function (string $typed, string $stored): void {
    $normalise = new NormaliseText;

    expect($normalise->forSearch($typed))->toBe($normalise->forSearch($stored));
})->with([
    'hamza' => ['احمد', 'أحمد'],
    'kaf' => ['ئاکام', 'ئاكام'],
    'yeh' => ['علی', 'علي'],
    'vowel marks and stretching' => ['محمد', 'مُحَمَّـد'],
    'heh with an invisible joiner' => ['هەولێر', "ه\u{647}\u{200C}ولێر"],
    'digits' => ['21034', '٢١٠٣٤'],
    'Persian digits' => ['21034', '۲۱۰۳۴'],
    'case and spaces' => ['  AZAD   karim ', 'Azad Karim'],
]);

it('reads a sign-in identifier from any keyboard', function (string $typed, string $identifier): void {
    expect(new NormaliseText()->identifier($typed))->toBe($identifier);
})->with([
    ['S21034 ', 's21034'],
    ['٢١٠٣٤', '21034'],
    [' Ahmed@UOZ.edu.krd', 'ahmed@uoz.edu.krd'],
]);

it('keeps case and spaces in passwords', function (): void {
    expect(new NormaliseText()->password(' Pass ٤۲ '))->toBe(' Pass 42 ');
});
