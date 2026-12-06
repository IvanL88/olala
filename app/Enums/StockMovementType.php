<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Inbound = 'inbound';
    case Adjustment = 'adjustment';
    case Reserve = 'reserve';
    case Release = 'release';
    case Sale = 'sale';
    case Return = 'return';
    case Correction = 'correction';
}