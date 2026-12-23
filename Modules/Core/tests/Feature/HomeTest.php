<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia;

it('shows the home page with the shared props', function (): void {
    config()->set('kani.university.name', 'Test University');

    $this->get('/', ['Accept-Language' => ''])
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Welcome')
            ->where('locale', 'ckb')
            ->where('timeZone', 'Asia/Baghdad')
            ->where('timeZoneLabel', null)
            ->where('appearance', ['style' => 'classic', 'theme' => 'system', 'updateUrl' => route('preferences.update')])
            ->where('university', ['name' => 'Test University', 'logoUrl' => null])
            ->where('user', null)
            ->where('navigation', ['primary' => [], 'sections' => []])
            ->where('unreadNotifications', 0)
            ->where('notificationsUrl', null));
});

it('sets the order of the style layers before any style sheet loads', function (): void {
    $this->get('/')->assertSeeInOrder(['<style>@layer tokens, base, components, shell;</style>', '<body>'], false);
});

it('uses no database query for a guest', function (): void {
    $this->expectsDatabaseQueryCount(0);

    $this->get('/')->assertOk();
});
