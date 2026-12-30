<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * An order arrived or changed status. Carries no data: the panel asks for the current count.
 * ShouldRescue: a websocket failure is only reported, so it never breaks the customer's checkout.
 */
class OrdersChanged implements ShouldBroadcastNow, ShouldDispatchAfterCommit, ShouldRescue
{
    use Dispatchable;

    public function __construct(private readonly int $storeId) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("stores.{$this->storeId}");
    }
}
