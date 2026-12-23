<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Users\Models\User;
use Modules\Users\Services\SessionRegistry;

final readonly class SignOut
{
    public function __construct(private SessionRegistry $sessions) {}

    public function handle(Request $request): void
    {
        $user = $request->user();

        if ($user instanceof User) {
            $this->sessions->end($user->id, $this->sessions->currentHash($request));
        }

        // Laravel's logout() would first change the unused "remember me" token in the database.
        Auth::logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
