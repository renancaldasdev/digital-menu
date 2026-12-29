<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Models\DeliveryZone;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ShowCheckoutController extends StorefrontController
{
    public function __invoke(Request $request): Response
    {
        $store = $this->currentStore($request);

        return Inertia::render('Checkout', [
            'store' => [
                ...$this->storeProps($store),
                'accepts_delivery' => $store->accepts_delivery,
                'accepts_pickup' => $store->accepts_pickup,
            ],
            // Sent back with the order: the same id twice is the same order, not a new one.
            'orderId' => (string) Str::ulid(),
            'products' => $this->catalogProducts($store),
            'zones' => $store->deliveryZones()->active()->orderBy('name')->get()->map(fn (DeliveryZone $zone) => [
                'id' => $zone->public_id,
                'name' => $zone->name,
                'fee_cents' => $zone->fee_cents,
            ]),
        ]);
    }
}
