<?php

namespace App\Enums;

enum PaymentModality: string
{
    case Transfer = 'transfer';
    case Cash = 'cash';
    case List = 'list';

    public function label(): string
    {
        return match ($this) {
            self::Transfer => 'Transferencia',
            self::Cash => 'Efectivo (-10%)',
            self::List => '3 cuotas (precio con tarjeta)',
        };
    }
}