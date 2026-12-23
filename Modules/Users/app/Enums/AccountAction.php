<?php

declare(strict_types=1);

namespace Modules\Users\Enums;

/**
 * What staff can do to somebody else's account.
 */
enum AccountAction: string
{
    case Edit = 'edit';
    case ResetPassword = 'reset_password';
    case Unlock = 'unlock';
    case Suspend = 'suspend';
    case Restore = 'restore';
    case Archive = 'archive';
    case Anonymise = 'anonymise';
    case Delete = 'delete';
    /** Lets staff edit the names and numbers of an account that the student system manages. */
    case TakeOver = 'take_over';
}
