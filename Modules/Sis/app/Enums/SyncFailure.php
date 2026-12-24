<?php

declare(strict_types=1);

namespace Modules\Sis\Enums;

/**
 * Why a sync changed nothing. The text is sis.failure.{value}.
 */
enum SyncFailure: string
{
    case Unreachable = 'unreachable';
    case KeyRefused = 'key_refused';
    /** The answer could not be read, or it stopped in the middle. */
    case BadAnswer = 'bad_answer';
    case NoPeople = 'no_people';
    case NoCourses = 'no_courses';
    case NoMembers = 'no_members';
    case NoConnector = 'no_connector';
    /** The server stopped it, for example during an update of Kani. */
    case Interrupted = 'interrupted';
    case Unexpected = 'unexpected';
}
