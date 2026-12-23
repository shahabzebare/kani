<?php

declare(strict_types=1);

namespace Modules\Users\Enums;

/**
 * The security emails. Nobody can turn them off. Their texts are users.mail.{value}.subject, .text and .button.
 */
enum AccountMessage: string
{
    case PasswordReset = 'password_reset';
    case Activation = 'activation';
    case EmailChange = 'email_change';
    /** Goes to the old address. */
    case EmailChanged = 'email_changed';
    case PasswordChanged = 'password_changed';
    case AccountLocked = 'account_locked';
}
