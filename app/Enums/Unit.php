<?php

namespace App\Enums;

enum Unit: string
{
    // Length/Height units
    case CM = 'cm';
    case M = 'm';
    case INCH = 'inch';

    // Weight units
    case G = 'g';
    case KG = 'kg';

    public function getLabel(): string
    {
        return match ($this) {
            self::CM => 'centimeters',
            self::M => 'meters',
            self::INCH => 'inches',
            self::G => 'grams',
            self::KG => 'kilograms',
        };
    }

    public function getType(): string
    {
        return match ($this) {
            self::CM, self::M, self::INCH => 'dimension',
            self::G, self::KG => 'weight',
        };
    }

    public static function forDimensions(): array
    {
        return [
            self::CM,
            self::M,
            self::INCH,
        ];
    }

    public static function forWeight(): array
    {
        return [
            self::G,
            self::KG,
        ];
    }
}
