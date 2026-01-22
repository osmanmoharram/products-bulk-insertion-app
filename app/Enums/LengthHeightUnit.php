<?php

namespace App\Enums;

enum LengthHeightUnit: string
{
    case CM = 'cm';
    case M = 'm';
    case INCH = 'inch';

    public function getLabel(): string
    {
        return match ($this) {
            self::CM => 'centimeters',
            self::M => 'meters',
            self::INCH => 'inches',
        };
    }
}
