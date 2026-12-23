<?php

declare(strict_types=1);

namespace Modules\Users\Enums;

enum AccountFilter: string
{
    case All = 'all';
    case Students = 'students';
    case Staff = 'staff';
    case Pending = 'pending';
    case Suspended = 'suspended';
    case NeverSignedIn = 'never_signed_in';
    case Archived = 'archived';
}
