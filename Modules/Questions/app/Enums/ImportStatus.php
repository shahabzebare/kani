<?php

declare(strict_types=1);

namespace Modules\Questions\Enums;

/**
 * How far an import is.
 */
enum ImportStatus: string
{
    /** The file isn't UTF-8. A teacher has to say which letters look right. */
    case AwaitingEncoding = 'awaiting_encoding';
    case Parsing = 'parsing';
    /** Nothing is in the bank yet. */
    case PreviewReady = 'preview_ready';
    case Committing = 'committing';
    case Completed = 'completed';
    case Failed = 'failed';
    case Undone = 'undone';
}
