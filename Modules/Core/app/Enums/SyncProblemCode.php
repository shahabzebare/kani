<?php

declare(strict_types=1);

namespace Modules\Core\Enums;

/**
 * Everything the student system sync leaves for a person to decide. The text is sis.problem.{value}.
 */
enum SyncProblemCode: string
{
    // Any record
    case RecordInvalid = 'record_invalid';
    case RecordTwice = 'record_twice';
    case RecordFailed = 'record_failed';

    // Organisation units
    case UnitUnknown = 'unit_unknown';
    case UnitCodeTaken = 'unit_code_taken';
    case UnitMisplaced = 'unit_misplaced';
    case UnitMoved = 'unit_moved';

    // Accounts
    case NumberTaken = 'number_taken';
    case UsernameTaken = 'username_taken';
    case EmailTaken = 'email_taken';
    case ContactUnusable = 'contact_unusable';
    case ManualAccountKept = 'manual_account_kept';
    case AccountErased = 'account_erased';
    case AdministratorKept = 'administrator_kept';

    // Terms and courses
    case TermMissing = 'term_missing';
    case CourseCodeTaken = 'course_code_taken';
    case CourseDeleted = 'course_deleted';
    case CourseMissing = 'course_missing';
    case CourseUnknown = 'course_unknown';

    // Course members
    case PersonUnknown = 'person_unknown';
    case RoleUnknown = 'role_unknown';
    case SuspensionKept = 'suspension_kept';
}
