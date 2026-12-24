<?php

declare(strict_types=1);

namespace Modules\Core\Enums;

/**
 * What the student system sync did to one record.
 */
enum SyncAction: string
{
    case Created = 'created';
    case Updated = 'updated';
    /** A record that was already in Kani now belongs to the student system. */
    case Adopted = 'adopted';
    case Suspended = 'suspended';
    case Reactivated = 'reactivated';
    /** The student system now also lists somebody who was added to the course by hand. */
    case SourceAdded = 'source_added';
    /** The student system no longer lists somebody who stays in the course for another reason. */
    case SourceRemoved = 'source_removed';
}
