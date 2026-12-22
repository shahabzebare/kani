<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia;
use Modules\Users\Models\User;

it('shares the signed-in user with every page', function (): void {
    $user = User::factory()->create(['given_name' => 'Azad', 'father_name' => 'Karim']);

    $this->actingAs($user)
        ->get('/')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('user', ['name' => 'Azad Karim', 'initials' => 'AK', 'profileUrl' => null, 'settingsUrl' => null, 'logoutUrl' => null]));
});
