<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Users\Actions\SignIn;
use Modules\Users\Actions\SignOut;
use Modules\Users\Data\SignInData;

final readonly class SignInController
{
    public function create(): Response
    {
        return Inertia::render('Users::SignIn', [
            'signInUrl' => route('login.store'),
            'forgottenPasswordUrl' => route('password.request'),
            'activateUrl' => route('activate'),
        ]);
    }

    public function store(SignInData $data, Request $request, SignIn $signIn): RedirectResponse
    {
        $signIn->handle($data, $request);

        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request, SignOut $signOut): RedirectResponse
    {
        $signOut->handle($request);

        // The next person on a shared computer can't go back to these pages.
        Inertia::clearHistory();

        return to_route('login');
    }
}
