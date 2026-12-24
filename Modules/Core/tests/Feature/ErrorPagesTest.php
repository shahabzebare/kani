<?php

declare(strict_types=1);

use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;
use Modules\Core\Enums\Locale;
use Modules\Core\Http\Middleware\HandleInertiaRequests;

beforeEach(function (): void {
    Route::middleware('web')->get('answers/{status}', fn (string $status) => abort((int) $status, 'Secret detail'));
});

it('says inside the app that there is no access or no page', function (string $address, int $status): void {
    $this->get($address, ['Accept-Language' => 'ar-IQ'])
        ->assertStatus($status)
        ->assertDontSee('Secret detail')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Error')
            ->where('status', $status)
            ->where('locale', 'ar')
            ->where('user', null)
            ->has('navigation'));
})->with([
    'no access' => ['/answers/403', 403],
    'no page' => ['/answers/404', 404],
    'an unknown address' => ['/no/such/page', 404],
]);

it('answers other programs without a page', function (): void {
    $this->getJson('/no/such/page')->assertNotFound()->assertJsonStructure(['message'])->assertJsonMissingPath('component');
});

it('has a plain page for other errors, in the language of the person', function (int $status, string $title): void {
    config(['app.debug' => false]);

    $this->get("/answers/{$status}", ['Accept-Language' => 'en'])
        ->assertStatus($status)
        ->assertSee($title)
        ->assertSee('lang="en"', false)
        ->assertDontSee('Secret detail');
})->with([
    [410, 'Something went wrong'],
    [419, 'This page was open for too long'],
    [429, 'Too many tries'],
    [500, 'Something went wrong'],
    [503, 'Kani is not available now'],
]);

it('shows the plain page when no session exists', function (): void {
    Route::get('outside', fn () => abort(404));

    $this->get('/outside')->assertNotFound()->assertSee(__('error.not_found_title'));
});

it('has one page for lost connections, the same for everybody and in every language', function (): void {
    $this->expectsDatabaseQueryCount(0);
    $response = $this->get('/offline')->assertOk();

    expect($response->headers->getCookies())->toBe([]);

    foreach (Locale::cases() as $locale) {
        $response->assertSee('lang="'.$locale->htmlLang().'"', false)->assertSee(__('error.offline_text', locale: $locale->value));
    }
});

it('keeps pages out of the stores of the browser', function (): void {
    $version = (string) resolve(HandleInertiaRequests::class)->version(request());

    expect($this->get('/')->headers->get('Cache-Control'))->toBe('no-store, private')
        ->and($this->get('/', ['X-Inertia' => 'true', 'X-Inertia-Version' => $version])->assertOk()->headers->get('Cache-Control'))->toBe('no-store, private');
});

it('leaves the headers of files alone', function (): void {
    Route::middleware('web')->get('report', fn (): ResponseFactory|Response => response('a,b', headers: ['Content-Type' => 'text/csv', 'Cache-Control' => 'private, max-age=60']));

    expect($this->get('/report')->headers->get('Cache-Control'))->toBe('max-age=60, private');
});
