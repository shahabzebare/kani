<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Users\Events\UserSignedIn;
use Modules\Users\Models\User;
use Modules\Users\Services\SessionRegistry;

/**
 * Signs a person in once they have proved who they are. The session gets a new id.
 */
final readonly class StartUserSession
{
    public function __construct(private SessionRegistry $sessions) {}

    public function handle(User $user, Request $request): void
    {
        $user->update(['last_login_at' => now(), 'last_login_ip' => $request->ip(), 'last_seen_at' => now()]);

        Auth::login($user);
        $this->sessions->start($user, $request);

        event(new UserSignedIn($user->id));
    }
}
