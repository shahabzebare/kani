<?php

declare(strict_types=1);

namespace Modules\Questions\Enums;

enum TextEncoding: string
{
    case Utf8 = 'UTF-8';
    case Utf16LittleEndian = 'UTF-16LE';
    case Utf16BigEndian = 'UTF-16BE';
    case ArabicWindows = 'windows-1256';
    case WesternWindows = 'windows-1252';
    case ArabicIso = 'ISO-8859-6';

    /**
     * Those that no computer can tell apart for sure.
     *
     * @return list<self>
     */
    public static function uncertain(): array
    {
        return [self::ArabicWindows, self::WesternWindows, self::ArabicIso];
    }
}
