<?php

declare(strict_types=1);

namespace Modules\Questions\Enums;

enum ImportFormat: string
{
    case MoodleXml = 'moodle_xml';
    case Gift = 'gift';
}
