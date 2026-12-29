<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The cart lives in the browser, so the page gets the whole catalog to check items and prices. */
class ShowCartController extends StorefrontController
{
    public function __invoke(Request $request): Response
    {
        $store = $this->currentStore($request);

        return Inertia::render('Cart', [
            'store' => $this->storeProps($store),
            'products' => $this->catalogProducts($store),
        ]);
    }
}
