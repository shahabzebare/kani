<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\StaffAccess;
use Modules\Users\Data\Reach;
use Modules\Users\Enums\Ability;
use Modules\Users\Models\User;

final readonly class SessionCurrentUser implements CurrentUser
{
    public function __construct(private StaffAccess $access) {}

    public function id(): int
    {
        $user = Auth::user();

        throw_unless($user instanceof User, AuthenticationException::class);

        return $user->id;
    }

    public function can(Ability $ability, ?int $orgUnitId = null): bool
    {
        return $this->access->allows($this->id(), $ability, $orgUnitId);
    }

    public function authorize(Ability $ability, ?int $orgUnitId = null): void
    {
        throw_unless($this->can($ability, $orgUnitId), AuthorizationException::class);
    }

    public function reach(Ability $ability): Reach
    {
        return $this->access->reach($this->id(), $ability);
    }
}
