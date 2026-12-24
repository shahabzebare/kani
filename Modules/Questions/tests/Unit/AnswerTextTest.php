<?php

declare(strict_types=1);

use Modules\Questions\Enums\TextMatching;
use Modules\Questions\Services\AnswerText;

it('accepts the ways people type the same answer', function (string $accepted, string $answer, TextMatching $matching, bool $fits): void {
    expect(new AnswerText()->matches($accepted, $answer, $matching, false))->toBe($fits);
})->with([
    ['أربيل', 'اربيل', TextMatching::Standard, true],
    ['أربيل', 'اربيل', TextMatching::None, false],
    ['هەولێر', 'ھەولێر', TextMatching::Standard, true],
    ['كركوك', 'کرکوک', TextMatching::Standard, true],
    ['مُحَمَّد', 'محمد', TextMatching::Standard, true],
    ['بغداد', 'بـــغداد', TextMatching::Standard, true],
    ['2026', '٢٠٢٦', TextMatching::Standard, true],
    ['2026', '۲۰۲۶', TextMatching::Standard, true],
    ['علي', 'على', TextMatching::Standard, true],
    ['ئێوە', 'یێوە', TextMatching::Standard, false],
    ['ئێوە', 'یێوە', TextMatching::Lenient, true],
    ['دێ', 'دی', TextMatching::Lenient, false],
    ['مدرسة', 'مدرسه', TextMatching::Standard, false],
    ['مدرسة', 'مدرسه', TextMatching::Lenient, true],
    'letters copied from a PDF' => ['سلام', "\u{FEB3}\u{FEFC}\u{FEE1}", TextMatching::Standard, true],
    ['New York', '  new   york ', TextMatching::Standard, true],
    ['New York', 'new  york', TextMatching::None, false],
    ['Hewlêr', 'hewlêr', TextMatching::Standard, true],
    ['Hewlêr', 'Hewler', TextMatching::Standard, false],
    ['photo*synthesis', 'photosynthesis', TextMatching::Standard, true],
    ['photo*synthesis', 'photo and synthesis', TextMatching::Standard, true],
    ['photo*synthesis', 'photo', TextMatching::Standard, false],
    'the ends may not overlap' => ['aba*aba', 'ababa', TextMatching::Standard, false],
    ['a*b*c', 'a1b2c', TextMatching::Standard, true],
    ['a*b*c', 'a1c', TextMatching::Standard, false],
    ['a*b*b*c', 'abc', TextMatching::Standard, false],
    ['*', 'anything', TextMatching::Standard, true],
    ['5\*', '5*', TextMatching::Standard, true],
    ['5\*', '55', TextMatching::Standard, false],
]);

it('can tell capitals apart', function (): void {
    expect(new AnswerText()->matches('NaCl', 'nacl', TextMatching::Standard, caseSensitive: true))->toBeFalse()
        ->and(new AnswerText()->matches('NaCl', 'NaCl', TextMatching::Standard, caseSensitive: true))->toBeTrue();
});

it('is not slowed down by a pattern full of stars', function (): void {
    $before = hrtime(true);
    new AnswerText()->matches(str_repeat('*a', 100).'b', str_repeat('a', 500), TextMatching::Standard, false);

    expect((hrtime(true) - $before) / 1e6)->toBeLessThan(100);
});
