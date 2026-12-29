<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Models\Category;
use App\Support\Money;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Props are listed one by one: this page is open to anyone. */
class ShowMenuController extends StorefrontController
{
    public function __invoke(Request $request): Response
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
}
