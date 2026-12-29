<?php

declare(strict_types=1);

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use App\Support\CurrentStore;
use App\Support\Money;
use Inertia\Inertia;
use Inertia\Response;

/** How the store hands over the orders: delivery, pickup, times, minimum and the neighborhoods served. */
class EditDeliveryController extends Controller
{
    public function __invoke(CurrentStore $currentStore): Response
    {
        return Inertia::render('Delivery', [
            'settings' => $currentStore->get()?->only([
                'accepts_delivery', 'accepts_pickup', 'min_order_cents', 'delivery_time_minutes', 'pickup_time_minutes',
            ]),
            'zones' => DeliveryZone::query()->orderBy('name')->get()->map(fn (DeliveryZone $zone) => [
                'id' => $zone->public_id,
                'name' => $zone->name,
                'fee' => Money::format($zone->fee_cents),
                'fee_cents' => $zone->fee_cents,
                'is_active' => $zone->is_active,
            ]),
        ]);
    }
}
