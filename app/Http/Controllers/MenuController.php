<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\Money;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Public pages of the store in the subdomain. Props are listed one by one: these pages are open to anyone. */
class MenuController extends StorefrontController
{
    public function index(Request $request): Response
    {
        $store = $this->currentStore($request);
        $minFee = $store->accepts_delivery ? $store->deliveryZones()->active()->min('fee_cents') : null;

        return Inertia::render('Menu', [
            'store' => [
                ...$this->storeProps($store),
                'description' => $store->description,
                'delivery_time_minutes' => $store->delivery_time_minutes,
                'pickup_time_minutes' => $store->pickup_time_minutes,
                'accepts_delivery' => $store->accepts_delivery,
                'accepts_pickup' => $store->accepts_pickup,
                'delivery_fee' => $minFee === null ? null : Money::format((int) $minFee),
                'cover_url' => $this->imageUrl($store->cover_path),
                'logo_url' => $this->imageUrl($store->logo_path),
                'min_order' => $store->min_order_cents > 0 ? Money::format($store->min_order_cents) : null,
            ],
            'categories' => $this->catalog($store)->map(fn (Category $category) => [
                'id' => $category->public_id,
                'name' => $category->name,
                'products' => $category->products->map($this->productProps(...)),
            ]),
        ]);
    }

    public function product(Request $request, string $slug, string $product): Response
    {
        $store = $this->currentStore($request);
        $found = $this->productsOnSale($store)
            ->where('public_id', $product)
            ->firstOrFail();

        abort_unless($this->canBeOrdered($found), 404);

        return Inertia::render('Product', [
            'store' => $this->storeProps($store),
            'product' => $this->productProps($found),
        ]);
    }

    /** The cart lives in the browser, so the page gets the whole catalog to check items and prices. */
    public function cart(Request $request): Response
    {
        $store = $this->currentStore($request);

        return Inertia::render('Cart', [
            'store' => $this->storeProps($store),
            'products' => $this->catalogProducts($store),
        ]);
    }
}
