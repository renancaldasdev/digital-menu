<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\Store;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/** Public menu of the store in the subdomain. Props are listed one by one: this page is open to anyone. */
class MenuController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');

        $categories = $store->categories()
            ->active()
            ->whereHas('products', fn ($query) => $query->active())
            ->with([
                'products' => fn ($query) => $query->active(),
                'products.optionGroups.options' => fn ($query) => $query->active(),
            ])
            ->get();

        $minFee = $store->accepts_delivery ? $store->deliveryZones()->active()->min('fee_cents') : null;

        return Inertia::render('Menu', [
            'store' => [
                'name' => $store->name,
                'description' => $store->description,
                'brand_color' => $store->brand_color,
                'is_open' => $store->isOpenNow(),
                'delivery_time_minutes' => $store->delivery_time_minutes,
                'pickup_time_minutes' => $store->pickup_time_minutes,
                'accepts_delivery' => $store->accepts_delivery,
                'accepts_pickup' => $store->accepts_pickup,
                'delivery_fee' => $minFee === null ? null : Money::format((int) $minFee),
                'cover_url' => $this->imageUrl($store->cover_path),
                'logo_url' => $this->imageUrl($store->logo_path),
                'min_order' => $store->min_order_cents > 0 ? Money::format($store->min_order_cents) : null,
            ],
            'categories' => $categories->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'products' => $category->products->map(fn (Product $product) => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'description' => $product->description,
                    'price' => $this->priceLabel($product),
                    'image_url' => $this->imageUrl($product->image_path),
                ]),
            ]),
        ]);
    }

    private function imageUrl(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }

    /** Cheapest valid price, with "a partir de" when some option changes it. */
    private function priceLabel(Product $product): string
    {
        $required = $product->optionGroups->sum(
            fn (OptionGroup $group) => $group->options->sortBy('price_cents')->take($group->min_select)->sum('price_cents'),
        );
        $price = Money::format($product->price_cents + (int) $required);
        $varies = $product->optionGroups->contains(
            fn (OptionGroup $group) => $group->options->contains('price_cents', '>', 0),
        );

        return $varies ? "a partir de {$price}" : $price;
    }
}
