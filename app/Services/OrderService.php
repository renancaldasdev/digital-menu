<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use InvalidArgumentException;

class OrderService
{
    /**
     * Moves the order one step or cancels it. The caller names the step, so a stale screen or a second click cannot skip one.
     *
     * @return bool false when the order already has this status
     *
     * @throws InvalidArgumentException when the order is at another step
     */
    public function changeStatus(Order $order, OrderStatus $status, ?string $reason = null): bool
    {
        if ($status === $order->status) {
            return false;
        }

        throw_unless(in_array($status, [$order->nextStatus(), OrderStatus::Cancelled], true), InvalidArgumentException::class);
        $order->transitionTo($status, $status === OrderStatus::Cancelled ? $reason : null);

        return true;
    }
}
