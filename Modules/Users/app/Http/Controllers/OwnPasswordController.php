<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers;

use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Users\Actions\ChangeOwnPassword;
use Modules\Users\Data\NewPasswordData;
use Modules\Users\Models\User;

final readonly class OwnPasswordController
{
    public function edit(#[CurrentUser] User $user): Response
    {
        return Inertia::render('Users::ChangePassword', [
            'saveUrl' => route('password.update'),
            'cancelUrl' => $user->must_change_password ? null : route('settings'),
            'minLength' => config()->integer('kani.accounts.password_min_length'),
        ]);
    }

    public function update(#[CurrentUser] User $user, NewPasswordData $data, Request $request, ChangeOwnPassword $changePassword): RedirectResponse
    {
        $wasTemporary = $user->must_change_password;
        $changePassword->handle($user, $data, $request);

        Inertia::flash('toast', __('users.password_changed'));

        return $wasTemporary ? redirect()->intended(route('home')) : to_route('settings');
    }
}
