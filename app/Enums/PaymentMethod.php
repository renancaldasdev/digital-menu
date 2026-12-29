<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case CardOnDelivery = 'card_on_delivery';
    case PixManual = 'pix_manual';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Dinheiro',
            self::CardOnDelivery => 'Cartão na entrega',
            self::PixManual => 'PIX',
        };
    }
}
