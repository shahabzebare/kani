<?php

declare(strict_types=1);

use Modules\Core\Enums\Locale;

it('remembers the interface preferences', function (): void {
    $this->from('/')
        ->put('/preferences', ['locale' => 'kmr-Arab', 'theme' => 'dark', 'style' => 'modern'])
        ->assertRedirect('/')
        ->assertCookie('kani_locale', 'kmr-Arab')
        ->assertCookie('kani_theme', 'dark')
        ->assertCookie('kani_style', 'modern');
});

it('changes only the preferences that were sent', function (): void {
    $this->put('/preferences', ['theme' => 'light'])
        ->assertCookie('kani_theme', 'light')
        ->assertCookieMissing('kani_locale')
        ->assertCookieMissing('kani_style');
});

it('rejects unknown values', function (): void {
    $this->put('/preferences', ['locale' => 'fr', 'theme' => 'pink', 'style' => 'retro'])
        ->assertSessionHasErrors(['locale', 'theme', 'style']);
});

it('renders the page in the chosen language, direction and theme', function (Locale $locale): void {
    $this->withCookies(['kani_locale' => $locale->value, 'kani_theme' => 'dark'])
        ->get('/')
        ->assertSee('lang="'.$locale->htmlLang().'" dir="'.$locale->direction().'" data-theme="dark"', escape: false);
})->with(Locale::cases());

it('falls back to the browser language, then to the site default', function (string $header, string $lang): void {
    $this->withCookie('kani_locale', 'not-a-locale')
        ->get('/', ['Accept-Language' => $header])
        ->assertSee("lang=\"{$lang}\"", escape: false);
})->with([
    ['fr-FR,ar-IQ;q=0.8,en;q=0.5', 'ar'],
    ['fr-FR', 'ckb'],
]);
