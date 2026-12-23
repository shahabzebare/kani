<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Users\Actions\RequestPasswordReset;
use Modules\Users\Actions\SetPasswordFromLink;
use Modules\Users\Data\ForgottenPasswordData;
use Modules\Users\Data\NewPasswordData;
use Modules\Users\Enums\TokenPurpose;
use Modules\Users\Models\AccountToken;

/**
 * Resetting a forgotten password and activating a new account end on the same page: choose a password.
 */
final readonly class PasswordRecoveryController
{
    public function create(Request $request): Response
    {
        return Inertia::render('Users::ForgottenPassword', [
            'sendUrl' => route('password.email'),
            'signInUrl' => route('login'),
            'isSent' => $request->session()->has('users.reset_requested'),
        ]);
    }

    public function store(ForgottenPasswordData $data, Request $request, RequestPasswordReset $requestReset): RedirectResponse
    {
        $requestReset->handle($data, $request);

        return to_route('password.request')->with('users.reset_requested', true);
    }

    public function edit(string $token): Response
    {
        $link = AccountToken::query()->findUsable($token, TokenPurpose::PasswordReset, TokenPurpose::Activation);

        return Inertia::render('Users::SetPassword', [
            'saveUrl' => $link === null ? null : route('password.set.store', $token),
            'forgottenPasswordUrl' => route('password.request'),
            'isNewAccount' => $link?->purpose === TokenPurpose::Activation,
            'minLength' => config()->integer('kani.accounts.password_min_length'),
        ]);
    }

    public function update(string $token, NewPasswordData $data, Request $request, SetPasswordFromLink $setPassword): RedirectResponse
    {
        $setPassword->handle($token, $data, $request);

        return to_route('home');
    }
}
