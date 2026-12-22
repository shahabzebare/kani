<?php

declare(strict_types=1);

use Modules\Core\Enums\Locale;
use Modules\Users\Models\User;
use Modules\Users\Services\FormatUserName;

beforeEach(function (): void {
    $this->user = User::factory()->make([
        'given_name' => 'ئاکام', 'father_name' => 'محمد', 'grandfather_name' => 'علی', 'family_name' => 'زاخۆیی',
        'given_name_latin' => 'Akam', 'father_name_latin' => 'Mohammed', 'grandfather_name_latin' => 'Ali', 'family_name_latin' => 'Zakhoyi',
    ]);
});

it('shows as many names as the site chose', function (string $format, string $name): void {
    config()->set('kani.accounts.name_format', $format);

    expect(new FormatUserName()->full($this->user, Locale::English))->toBe($name);
})->with([
    ['two', 'Akam Mohammed'],
    ['three', 'Akam Mohammed Zakhoyi'],
    ['full', 'Akam Mohammed Ali Zakhoyi'],
]);

it('uses the script of the reader', function (Locale $locale, string $name, string $initials): void {
    app()->setLocale($locale->value);

    expect(new FormatUserName()->full($this->user))->toBe($name)
        ->and(new FormatUserName()->initials($this->user))->toBe($initials);
})->with([
    [Locale::Sorani, 'ئاکام محمد زاخۆیی', 'ئم'],
    [Locale::Kurmanji, 'Akam Mohammed Zakhoyi', 'AM'],
]);

it('fills in for missing names', function (): void {
    $user = User::factory()->make(['given_name' => 'ئاکام', 'father_name' => 'محمد', 'grandfather_name' => 'علی']);

    expect(new FormatUserName()->full($user, Locale::English))->toBe('ئاکام محمد علی');
});
