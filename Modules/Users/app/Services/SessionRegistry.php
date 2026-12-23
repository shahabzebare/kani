<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Illuminate\Http\Request;
use Modules\Users\Models\User;
use Modules\Users\Models\UserSession;

/**
 * Knows where each person is signed in.
 */
final readonly class SessionRegistry
{
    /** Writing on every page view would only wear out the database. */
    private const int ACTIVITY_SECONDS = 300;

    private const string SEEN_AT = 'users.seen_at';

    public function __construct(private RevocableSessionHandler $sessions) {}

    public function start(User $user, Request $request): void
    {
        $request->session()->put(self::SEEN_AT, now()->getTimestamp());

        UserSession::query()->insert([
            'id' => '\x'.$this->currentHash($request),
            'user_id' => $user->id,
            'ip' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'last_activity_at' => now(),
        ]);
    }

    public function recordActivity(User $user, Request $request): void
    {
        $seenAt = $request->session()->get(self::SEEN_AT);

        if (is_int($seenAt) && now()->getTimestamp() - $seenAt < self::ACTIVITY_SECONDS) {
            return;
        }

        $request->session()->put(self::SEEN_AT, now()->getTimestamp());

        UserSession::query()->whereHash($this->currentHash($request))->update(['last_activity_at' => now(), 'ip' => $request->ip()]);
        User::query()->whereKey($user->id)->toBase()->update(['last_seen_at' => now()]);
    }

    public function end(int $userId, string $hash): void
    {
        if (UserSession::query()->of($userId)->whereHash($hash)->delete() > 0) {
            $this->sessions->end($hash);
        }
    }

    /**
     * @param  string|null  $exceptHash  the session to keep
     */
    public function endAll(int $userId, ?string $exceptHash = null): void
    {
        foreach (UserSession::query()->of($userId)->withHash()->get() as $session) {
            if ($session->hash !== $exceptHash) {
                $this->end($userId, $session->hash);
            }
        }
    }

    public function currentHash(Request $request): string
    {
        return RevocableSessionHandler::hash($request->session()->getId());
    }
}
