<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Requests\StoreOrderRequest;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;

class PlaceOrderController extends StorefrontController
{
    public function __invoke(StoreOrderRequest $request, CheckoutService $checkout): RedirectResponse
    {
        $store = $this->currentStore($request);
        $order = $checkout->placeOrder($store, $request->validated());

        if ($store->isDemo()) {
            // Not in the database: the order page reads it from the session.
            $request->session()->put('simulated_order', [
                'id' => $order->public_id,
                'props' => $this->orderProps($store, $order),
            ]);
        }

        return to_route('menu.order', [$store->slug, $order->public_id]);
    }
}
