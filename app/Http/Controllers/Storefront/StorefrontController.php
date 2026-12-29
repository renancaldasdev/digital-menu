<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Storage;

/** What the public pages of a store share: which products are on sale and how they reach the page. */
abstract class StorefrontController extends Controller
{
    protected function currentStore(Request $request): Store
    {
        return $request->attributes->get('store');
    }

    /** @return array{name: string, brand_color: string|null, is_open: bool, opens_label: string|null, is_demo: bool, min_order_cents: int} */
    protected function storeProps(Store $store): array
    {
        return [
            'name' => $store->name,
            'brand_color' => $store->brand_color,
            'is_open' => $store->isOpenNow(),
            'opens_label' => $store->nextOpeningLabel(),
            'is_demo' => $store->isDemo(),
            'min_order_cents' => (int) $store->min_order_cents,
        ];
    }

    /** @return Collection<int, Category> active categories that have something to sell */
    protected function catalog(Store $store): Collection
    {
        return $store->categories()
            ->active()
            ->with([
                'products' => fn ($query) => $query->active(),
                'products.optionGroups.options' => fn ($query) => $query->active(),
            ])
            ->get()
            ->each(fn (Category $category) => $category->setRelation(
                'products',
                $category->products->filter(fn (Product $product) => $product->canBeOrdered())->values(),
            ))
            ->filter(fn (Category $category) => $category->products->isNotEmpty())
            ->values();
    }

    /** @return SupportCollection<int, array<string, mixed>> */
    protected function catalogProducts(Store $store): SupportCollection
    {
        return $this->catalog($store)
            ->toBase()
            ->flatMap(fn (Category $category) => $category->products->map($this->productProps(...)))
            ->values();
    }

    /** @return array<string, mixed> */
    protected function productProps(Product $product): array
    {
        return [
            'id' => $product->public_id,
            'name' => $product->name,
            'description' => $product->description,
            'price' => $this->priceLabel($product),
            'price_cents' => $product->price_cents,
            'image_url' => $this->imageUrl($product->image_path),
            'option_groups' => $product->optionGroups
                ->filter(fn (OptionGroup $group) => $group->options->isNotEmpty())
                ->values()
                ->map(fn (OptionGroup $group) => [
                    'id' => $group->public_id,
                    'name' => $group->name,
                    'min_select' => $group->min_select,
                    'max_select' => $group->max_select,
                    'options' => $group->options->map(fn (Option $option) => [
                        'id' => $option->public_id,
                        'name' => $option->name,
                        'price_cents' => $option->price_cents,
                    ]),
                ]),
        ];
    }

    /** @return array<string, mixed> */
    protected function orderProps(Store $store, Order $order): array
    {
        $isDelivery = $order->fulfillment_type === FulfillmentType::Delivery;

        return [
            'number' => $order->number,
            'status' => $order->status->label(),
            'status_variant' => $order->status->chipVariant(),
            'is_pending' => $order->status === OrderStatus::Pending,
            'is_cancelled' => $order->status === OrderStatus::Cancelled,
            'is_finished' => $order->status->isFinal(),
            'fulfillment' => $order->fulfillment_type->label(),
            'minutes' => $isDelivery ? $store->delivery_time_minutes : $store->pickup_time_minutes,
            'payment' => $order->payment_method->label().($isDelivery ? ' na entrega' : ' na retirada'),
            'items' => $order->loadMissing('items.options')->items->map(fn (OrderItem $item) => [
                'summary' => $item->summary(),
                'notes' => $item->notes,
                'total' => Money::format($item->total_cents),
            ])->all(),
            'delivery_fee' => $isDelivery ? Money::format($order->delivery_fee_cents) : null,
            'total' => Money::format($order->total_cents),
        ];
    }

    protected function imageUrl(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }

    /** Cheapest valid price, with "a partir de" when some option changes it. */
    protected function priceLabel(Product $product): string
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
