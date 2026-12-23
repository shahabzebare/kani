<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers;

use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Users\Actions\ConfirmEmailChange;
use Modules\Users\Actions\RequestEmailChange;
use Modules\Users\Data\EmailChangeData;
use Modules\Users\Enums\TokenPurpose;
use Modules\Users\Models\AccountToken;
use Modules\Users\Models\User;

final readonly class OwnEmailController
{
    public function store(#[CurrentUser] User $user, EmailChangeData $data, RequestEmailChange $requestChange): RedirectResponse
    {
        $requestChange->handle($user, $data);

        Inertia::flash('toast', __('users.email_link_sent', ['email' => $data->email]));

        return to_route('profile');
    }

    /**
     * Opening the link changes nothing yet, because mail scanners open links too. The button on this page does.
     */
    public function edit(string $token): Response
    {
        $link = AccountToken::query()->findUsable($token, TokenPurpose::EmailChange);

        return Inertia::render('Users::ConfirmEmail', [
            'email' => $link?->payload,
            'confirmUrl' => $link === null ? null : route('email.confirm.store', $token),
            'homeUrl' => route('home'),
        ]);
    }

    public function update(string $token, ConfirmEmailChange $confirmChange): RedirectResponse
    {
        if (! $confirmChange->handle($token)) {
            return to_route('email.confirm', $token);
        }

        Inertia::flash('toast', __('users.email_confirmed'));

        return to_route('home');
    }
}
