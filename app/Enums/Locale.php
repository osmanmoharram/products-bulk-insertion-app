<?php

namespace App\Enums;

enum Locale: string
{
    case EN = 'en';
    case AR = 'ar';

    public function getLabel(): string
    {
        return match ($this) {
            self::EN => 'English',
            self::AR => 'Arabic',
        };
    }

    public function getNativeName(): string
    {
        return match ($this) {
            self::EN => 'English',
            self::AR => 'العربية',
        };
    }
}
