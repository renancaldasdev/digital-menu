<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShowProductController extends StorefrontController
{
    public function __invoke(Request $request, string $slug, string $product): Response
    {
        $store = $this->currentStore($request);
        $found = $store->productsOnSale()
            ->where('public_id', $product)
            ->firstOrFail();

        abort_unless($found->canBeOrdered(), 404);

        return Inertia::render('Product', [
            'store' => $this->storeProps($store),
            'product' => $this->productProps($found),
        ]);
    }
}
