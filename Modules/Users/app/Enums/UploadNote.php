<?php

declare(strict_types=1);

namespace Modules\Users\Enums;

/**
 * What staff should know about a row of an uploaded file. The Sis module has the texts, sis.upload.note.{value}.
 */
enum UploadNote: string
{
    // These stop the row.
    case NumberMissing = 'number_missing';
    case NameMissing = 'name_missing';
    case ValueInvalid = 'value_invalid';
    /** Of the username column, or the number that would become one. */
    case UsernameInvalid = 'username_invalid';
    case UsernameTaken = 'username_taken';
    /** The numbers in the row belong to two accounts. */
    case TwoAccounts = 'two_accounts';
    /** The account has another number of the same kind. */
    case NumberDiffers = 'number_differs';
    /** Kani has this number with more or fewer zeros at the start, which Excel likes to remove. */
    case ZerosDiffer = 'zeros_differ';
    case UnitMissing = 'unit_missing';
    case UnitUnknown = 'unit_unknown';
    case UnitAmbiguous = 'unit_ambiguous';
    case UnitNotYours = 'unit_not_yours';
    case AccountNotYours = 'account_not_yours';
    case AccountErased = 'account_erased';
    case ChangedSince = 'changed_since';

    // The row still counts.
    case FatherMissing = 'father_missing';
    case EmailUnusable = 'email_unusable';
    case EmailTaken = 'email_taken';
    case PhoneUnusable = 'phone_unusable';
    /** People may change these themselves in Kani. */
    case ContactKept = 'contact_kept';
    case UsernameKept = 'username_kept';
    case FromStudentSystem = 'from_student_system';
    case AccountClosed = 'account_closed';
}
