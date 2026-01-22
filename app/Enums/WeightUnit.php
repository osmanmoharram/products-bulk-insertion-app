<?php

namespace App\Enums;

enum WeightUnit: string
{
    case G = 'g';
    case KG = 'kg';

    public function getLabel(): string
    {
        return match ($this) {
            self::G => 'grams',
            self::KG => 'kilograms',
        };
    }
}
