<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case OutForDelivery = 'out_for_delivery';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Novo pedido',
            self::Confirmed => 'Confirmado',
            self::Preparing => 'Em preparo',
            self::OutForDelivery => 'Saiu para entrega',
            self::Completed => 'Entregue',
            self::Cancelled => 'Cancelado',
        };
    }

    /** Chip variant of the design system (cd-chip--{variant}). */
    public function chipVariant(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed, self::Preparing, self::OutForDelivery => 'info',
            self::Completed => 'success',
            self::Cancelled => 'danger',
        };
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Preparing, self::Cancelled],
            self::Preparing => [self::OutForDelivery, self::Completed, self::Cancelled], // pickup orders skip out_for_delivery
            self::OutForDelivery => [self::Completed, self::Cancelled],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }
}
