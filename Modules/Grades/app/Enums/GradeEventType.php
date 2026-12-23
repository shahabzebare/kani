<?php

declare(strict_types=1);

namespace Modules\Grades\Enums;

/**
 * What happened, in the grade history.
 */
enum GradeEventType: string
{
    case MarkSet = 'mark_set';
    case MarkCleared = 'mark_cleared';
    case OverrideSet = 'override_set';
    case OverrideCleared = 'override_cleared';
    case Excluded = 'excluded';
    case Included = 'included';
    case Withheld = 'withheld';
    case Unwithheld = 'unwithheld';
    case AbsentSet = 'absent_set';
    case FeedbackSet = 'feedback_set';
    case Released = 'released';
    case Hidden = 'hidden';
    case Scheduled = 'scheduled';
    case Locked = 'locked';
    case Unlocked = 'unlocked';
    case MaxRescaled = 'max_rescaled';
    case ItemCreated = 'item_created';
    case ItemChanged = 'item_changed';
    case ItemRemoved = 'item_removed';
    case CategoryCreated = 'category_created';
    case CategoryChanged = 'category_changed';
    case CategoryRemoved = 'category_removed';
    case GradebookChanged = 'gradebook_changed';
}
