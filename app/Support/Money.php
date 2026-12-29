<?php

declare(strict_types=1);

namespace App\Support;

class Money
{
    /** 4200 -> "R$ 42,00" */
    public static function format(int $cents): string
    {
        return 'R$ '.number_format($cents / 100, 2, ',', '.');
    }
}
