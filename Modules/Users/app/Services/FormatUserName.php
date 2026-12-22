<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Users\Models\User;

final readonly class FormatUserName
{
    public function full(User $user): string
    {
        return mb_trim($user->given_name.' '.$user->father_name);
    }

    public function initials(User $user): string
    {
        return mb_substr($user->given_name, 0, 1).mb_substr((string) $user->father_name, 0, 1);
    }
}
