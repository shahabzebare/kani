<?php

declare(strict_types=1);

namespace Modules\Users\Contracts;

use Modules\Users\Data\Reach;
use Modules\Users\Enums\Ability;

/**
 * The signed-in person. Safe to inject anywhere: it looks the person up on each call and keeps nothing.
 */
interface CurrentUser
{
    /**
     * Sends a visitor who is not signed in to the sign-in page.
     */
    public function id(): int;

    /**
     * The staff access of the signed-in person. See StaffAccess.
     */
    public function can(Ability $ability, ?int $orgUnitId = null): bool;

    /**
     * Answers with a 403 page when the person may not do this.
     */
    public function authorize(Ability $ability, ?int $orgUnitId = null): void;

    public function reach(Ability $ability): Reach;
}
