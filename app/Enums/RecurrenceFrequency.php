<?php

namespace App\Enums;

enum RecurrenceFrequency: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Zilnic',
            self::Weekly => 'Săptămânal',
            self::Monthly => 'Lunar',
            self::Yearly => 'Anual',
        };
    }
}
