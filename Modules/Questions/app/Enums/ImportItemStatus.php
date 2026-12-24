<?php

declare(strict_types=1);

namespace Modules\Questions\Enums;

/**
 * What an import can do with one question of the file.
 */
enum ImportItemStatus: string
{
    case Ok = 'ok';
    /** It comes in, but something about it changes. */
    case Warning = 'warning';
    case Error = 'error';
    case Unsupported = 'unsupported';
    /** The bank already has it. */
    case Duplicate = 'duplicate';
    case Imported = 'imported';
    /** The teacher left it out. */
    case Skipped = 'skipped';

    /**
     * Those a teacher can choose to import.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Ok, self::Warning, self::Duplicate];
    }
}
