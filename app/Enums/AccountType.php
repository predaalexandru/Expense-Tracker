<?php

namespace App\Enums;

enum AccountType: string
{
    case Cash = 'cash';
    case Bank = 'bank';
    case Savings = 'savings';
    case CreditCard = 'credit_card';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Numerar',
            self::Bank => 'Cont bancar',
            self::Savings => 'Economii',
            self::CreditCard => 'Card de credit',
            self::Other => 'Alt tip',
        };
    }
}
