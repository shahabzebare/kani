<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Users\Actions\ActivateWithCode;
use Modules\Users\Data\ActivationCodeData;

/**
 * Where a person with a paper slip activates their account.
 */
final readonly class ActivationCodeController
{
    public function create(): Response
    {
        return Inertia::render('Users::Activate', [
            'saveUrl' => route('activate.store'),
            'signInUrl' => route('login'),
            'minLength' => config()->integer('kani.accounts.password_min_length'),
        ]);
    }

    public function store(ActivationCodeData $data, Request $request, ActivateWithCode $activate): RedirectResponse
    {
        $activate->handle($data, $request);

        return to_route('home');
    }
}
