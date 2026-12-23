<?php

declare(strict_types=1);

namespace Modules\Users\Enums;

/**
 * What the link in an email is for.
 */
enum TokenPurpose: string
{
    case PasswordReset = 'password_reset';
    case Activation = 'activation';
    case EmailChange = 'email_change';

    public function lifetimeInMinutes(): int
    {
        return match ($this) {
            self::PasswordReset => config()->integer('kani.accounts.reset_link_lifetime'),
            self::Activation => 7 * 24 * 60,
            self::EmailChange => 24 * 60,
        };
    }
}
