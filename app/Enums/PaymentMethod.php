<?php

namespace App\Enums;

enum PaymentMethod: string
{
    use HasLabel;

    case Cash = 'cash';
    case Transfer = 'transfer';
    case Qris = 'qris';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Tunai',
            self::Transfer => 'Transfer bank',
            self::Qris => 'QRIS',
        };
    }
}
