<?php

namespace App\Enums;

enum Currency: string
{
    case USD = 'USD';
    case SAR = 'SAR';
    case usd = 'usd';
    case sar = 'sar';

    public function getLabel(): string
    {
        return match ($this) {
            self::USD => 'US Dollar',
            self::SAR => 'Saudi Riyal',
        };
    }

    public function getSymbol(): string
    {
        return match ($this) {
            self::USD => '$',
            self::SAR => 'ر.س',
        };
    }
}
