<?php

declare(strict_types=1);

namespace Modules\Users\Enums;

enum OrgUnitType: string
{
    case University = 'university';
    case College = 'college';
    case Department = 'department';
    case Centre = 'centre';
    case Office = 'office';

    /**
     * The kinds of unit that may sit directly under this one.
     *
     * @return list<self>
     */
    public function childTypes(): array
    {
        return match ($this) {
            self::University => [self::College, self::Department, self::Centre, self::Office],
            self::College => [self::Department, self::Centre, self::Office],
            self::Department, self::Centre, self::Office => [self::Centre, self::Office],
        };
    }
}
