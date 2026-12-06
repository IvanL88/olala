<?php

namespace App\Support;

class Money
{
    public static function ar(float $amount): string
    {
        return '$ '.number_format($amount, 2, ',', '.');
    }
}