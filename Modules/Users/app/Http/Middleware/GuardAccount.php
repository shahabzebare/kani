<?php

declare(strict_types=1);

namespace Modules\Users\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Users\Actions\SignOut;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Models\User;
use Modules\Users\Services\SessionRegistry;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs on every page: shuts out an account that was suspended or archived, and holds a person with a temporary password
 * at the page where they choose their own.
 */
final readonly class GuardAccount
{
    private const array OPEN_WITH_TEMPORARY_PASSWORD = ['password.change', 'password.update', 'logout', 'preferences.update'];

    public function __construct(
        private SessionRegistry $sessions,
        private SignOut $signOut,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if ($user->status !== AccountStatus::Active) {
            $this->signOut->handle($request);

            return to_route('login');
        }

        if ($user->must_change_password && ! $request->routeIs(...self::OPEN_WITH_TEMPORARY_PASSWORD)) {
            return to_route('password.change');
        }

        $this->sessions->recordActivity($user, $request);

        return $next($request);
    }
}
