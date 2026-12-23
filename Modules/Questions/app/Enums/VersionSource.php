<?php

declare(strict_types=1);

namespace Modules\Questions\Enums;

/**
 * Where a version came from.
 */
enum VersionSource: string
{
    case Manual = 'manual';
    case Import = 'import';
    /** A teacher has to approve it before students can get it. */
    case AiDraft = 'ai_draft';
    case Copy = 'copy';
}
