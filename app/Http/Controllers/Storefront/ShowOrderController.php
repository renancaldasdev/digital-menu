<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The link opens without login, so it never shows the phone or the address. */
class ShowOrderController extends StorefrontController
{
    public function __invoke(Request $request, string $slug, string $order): Response
    {
        $store = $this->currentStore($request);
        $simulated = $request->session()->get('simulated_order');

        if ($store->isDemo() && ($simulated['id'] ?? null) === $order) {
            return Inertia::render('Order', [
                'store' => $this->storeProps($store),
                'order' => $simulated['props'],
                'whatsappUrl' => null,
            ]);
        }

        $found = $store->orders()->where('public_id', $order)->firstOrFail();
        $whatsapp = (string) preg_replace('/\D+/', '', $store->whatsapp);

        return Inertia::render('Order', [
            'store' => $this->storeProps($store),
            'order' => $this->orderProps($store, $found),
            'whatsappUrl' => 'https://wa.me/'.(strlen($whatsapp) <= 11 ? '55' : '').$whatsapp
                .'?text='.rawurlencode("Olá! Fiz o pedido #{$found->number} pelo cardápio."),
        ]);
    }
}
