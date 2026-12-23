<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers;

use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Users\Data\SessionData;
use Modules\Users\Models\User;
use Modules\Users\Models\UserSession;
use Modules\Users\Services\DescribeDevice;
use Modules\Users\Services\SessionRegistry;

final readonly class SettingsController
{
    private const int SESSIONS_SHOWN = 50;

    public function __construct(private SessionRegistry $registry) {}

    public function show(#[CurrentUser] User $user, Request $request, DescribeDevice $device): Response
    {
        $current = $this->registry->currentHash($request);
        $sessions = UserSession::query()->of($user->id)->withHash()->latest('last_activity_at')->limit(self::SESSIONS_SHOWN)->get();

        return Inertia::render('Users::Settings', [
            'profileUrl' => route('profile'),
            'passwordUrl' => route('password.change'),
            'sessionsUrl' => route('sessions.destroy-others'),
            'sessions' => $sessions->map(fn (UserSession $session): SessionData => new SessionData(
                hash: $session->hash,
                browser: $device->browser((string) $session->user_agent),
                system: $device->system((string) $session->user_agent),
                ip: $session->ip,
                lastActivityAt: $session->last_activity_at->toIso8601String(),
                isCurrent: $session->hash === $current,
            )),
        ]);
    }

    public function endSession(#[CurrentUser] User $user, string $hash): RedirectResponse
    {
        $this->registry->end($user->id, $hash);

        Inertia::flash('toast', __('users.session_ended'));

        return to_route('settings');
    }

    public function endOtherSessions(#[CurrentUser] User $user, Request $request): RedirectResponse
    {
        $this->registry->endAll($user->id, $this->registry->currentHash($request));

        Inertia::flash('toast', __('users.sessions_ended'));

        return to_route('settings');
    }
}
